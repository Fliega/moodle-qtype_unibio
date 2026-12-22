<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace qtype_unibio\local\kinetics;

use qtype_unibio\local\label;
use qtype_unibio\local\part;

/**
 * Finds problems in the definition of a kinetics task.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class kinetics_check {
    /** @var float[] Smallest and largest number for concentrations and rates. */
    private const RANGE = [0.001, 1000000];

    /** @var int[] Fewest and most concentrations. */
    private const CONCENTRATIONS = [4, 12];

    /** @var int Most curves. More cannot be told apart in the drawing. */
    private const MAX_CURVES = 3;

    /** @var int Most samples. */
    private const MAX_SAMPLES = 10;

    /** @var float[] Smallest and largest tolerance, as a share of the right number. */
    private const TOLERANCE = [0.01, 0.5];

    /** @var float[] Smallest and largest steepness of a standard curve; it falls if the number is negative. */
    private const SLOPE = [0.1, 10];

    /** @var float Largest absorbance. */
    private const MAX_ABSORBANCE = 1000;

    /** @var float Least change of the absorbance within the tolerance, as a share of the whole curve. */
    private const MIN_CHANGE = 0.02;

    /**
     * Problems in a definition.
     *
     * @param array $definition Decoded definition.
     * @return string[]
     */
    public static function problems(array $definition): array {
        $subtypes = [kinetics_task::MICHAELIS_MENTEN, kinetics_task::ELISA];
        if (!in_array($definition['subtype'] ?? null, $subtypes, true)) {
            return [self::message('kineticssubtype')];
        }
        foreach (['x_label', 'y_label'] as $entry) {
            if (isset($definition[$entry]) && !label::is_valid($definition[$entry])) {
                return [self::message('axislabel', label::MAX_LENGTH)];
            }
        }
        if (!self::is_scale($definition['concentrations'] ?? null)) {
            return [self::message('concentrations', [
                'min' => self::CONCENTRATIONS[0],
                'max' => self::CONCENTRATIONS[1],
                'smallest' => self::RANGE[0],
                'largest' => self::RANGE[1],
            ])];
        }
        return $definition['subtype'] === kinetics_task::ELISA
            ? self::elisa_problems($definition)
            : self::entry_problems($definition, 'curves', self::MAX_CURVES, self::curve_problem(...));
    }

    /**
     * Problems of an ELISA task.
     *
     * @param array $definition Definition.
     * @return string[]
     */
    private static function elisa_problems(array $definition): array {
        if (!self::is_standard_curve($definition['standard_curve'] ?? null)) {
            return [self::message('standardcurve', self::MAX_ABSORBANCE)];
        }
        if (!is_bool($definition['show_curve'] ?? true)) {
            return [self::message('showcurve')];
        }
        return self::entry_problems($definition, 'samples', self::MAX_SAMPLES, self::sample_problem(...));
    }

    /**
     * Problems in a list of curves or samples.
     *
     * @param array $definition Definition.
     * @param string $name Name of the list.
     * @param int $max Most entries.
     * @param callable $check Returns the first problem of an entry, or null.
     * @return string[]
     */
    private static function entry_problems(array $definition, string $name, int $max, callable $check): array {
        $entries = $definition[$name] ?? null;
        if (!is_array($entries) || !array_is_list($entries) || !$entries || count($entries) > $max) {
            return [self::message($name, $max)];
        }
        $problems = [];
        $labels = [];
        foreach ($entries as $index => $entry) {
            $problem = self::common_problem($entry, $labels) ?? $check($entry, $definition);
            if ($problem !== null) {
                $problems[] = self::message(rtrim($name, 's'), ['number' => $index + 1, 'problem' => $problem]);
            } else {
                $labels[] = trim($entry['label']);
            }
        }
        return $problems;
    }

    /**
     * The first problem that curves and samples can both have.
     *
     * @param mixed $entry Curve or sample.
     * @param string[] $labels Labels of the entries before.
     * @return string|null
     */
    private static function common_problem(mixed $entry, array $labels): ?string {
        if (!is_array($entry) || !label::is_valid($entry['label'] ?? null) || in_array(trim($entry['label']), $labels, true)) {
            return self::message('uniquelabel', label::MAX_LENGTH);
        }
        if (!self::is_number($entry['tolerance'] ?? quantity::DEFAULT_TOLERANCE, self::TOLERANCE)) {
            return self::message('tolerance', ['min' => self::TOLERANCE[0], 'max' => self::TOLERANCE[1]]);
        }
        return part::is_weight($entry['weight'] ?? 1) ? null : self::message('weight');
    }

    /**
     * The first problem of the numbers of a curve.
     *
     * @param array $curve Curve.
     * @param array $definition Definition.
     * @return string|null
     */
    private static function curve_problem(array $curve, array $definition): ?string {
        if (!self::is_number($curve['vmax'] ?? null, self::RANGE) || !self::is_number($curve['km'] ?? null, self::RANGE)) {
            return self::message('curvevalues', ['min' => self::RANGE[0], 'max' => self::RANGE[1]]);
        }
        // Otherwise the points show only the straight or only the flat part of the curve.
        return self::is_between($curve['km'], $definition['concentrations']) ? null : self::message('curverange');
    }

    /**
     * The first problem of the concentration of a sample.
     *
     * @param array $sample Sample.
     * @param array $definition Definition.
     * @return string|null
     */
    private static function sample_problem(array $sample, array $definition): ?string {
        $concentration = $sample['concentration'] ?? null;
        if (!self::is_number($concentration, self::RANGE) || !self::is_between($concentration, $definition['concentrations'])) {
            return self::message('samplerange');
        }
        $curve = $definition['standard_curve'];
        $tolerance = $sample['tolerance'] ?? quantity::DEFAULT_TOLERANCE;
        $change = kinetics_task::absorbance($curve, $concentration * (1 + $tolerance))
            - kinetics_task::absorbance($curve, $concentration * (1 - $tolerance));
        $flat = abs($change) < self::MIN_CHANGE * ($curve['top'] - $curve['bottom']);
        return $flat ? self::message('sampleflat') : null;
    }

    /**
     * Whether a number lies between the smallest and the largest concentration.
     *
     * @param int|float $value Number.
     * @param array $concentrations Concentrations.
     * @return bool
     */
    private static function is_between(int|float $value, array $concentrations): bool {
        return $value > min($concentrations) && $value < max($concentrations);
    }

    /**
     * Whether a value is a list of different concentrations.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function is_scale(mixed $value): bool {
        if (!is_array($value) || !array_is_list($value)) {
            return false;
        }
        $numbers = array_filter($value, static fn(mixed $number): bool => self::is_number($number, self::RANGE));
        return count($value) >= self::CONCENTRATIONS[0] && count($value) <= self::CONCENTRATIONS[1]
            && count(array_unique($numbers)) === count($value);
    }

    /**
     * Whether a value describes a standard curve.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function is_standard_curve(mixed $value): bool {
        if (!is_array($value) || !self::is_number($value['bottom'] ?? null, [0, self::MAX_ABSORBANCE])) {
            return false;
        }
        $slope = $value['slope'] ?? null;
        // Absorbances are shown with three decimals, so a curve lower than 0.1 would have steps.
        return self::is_number($value['top'] ?? null, [$value['bottom'] + 0.1, self::MAX_ABSORBANCE])
            && self::is_number($value['ec50'] ?? null, self::RANGE)
            && self::is_number(is_int($slope) || is_float($slope) ? abs($slope) : null, self::SLOPE);
    }

    /**
     * Whether a value is a number within limits.
     *
     * @param mixed $value Value.
     * @param array $limits Smallest and largest number.
     * @return bool
     */
    private static function is_number(mixed $value, array $limits): bool {
        return (is_int($value) || is_float($value)) && $value >= $limits[0] && $value <= $limits[1];
    }

    /**
     * An error message.
     *
     * @param string $name Part of the string name.
     * @param mixed $a Data for the string.
     * @return string
     */
    private static function message(string $name, mixed $a = null): string {
        return get_string('error:' . $name, 'qtype_unibio', $a);
    }
}
