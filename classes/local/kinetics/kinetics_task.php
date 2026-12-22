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

/**
 * A diagram with points that follow a known curve, and the numbers students read off it.
 *
 * Michaelis-Menten tasks ask for Vmax and Km of each curve, ELISA tasks for the concentration of samples.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class kinetics_task {
    /** @var string Reaction rate against substrate concentration. */
    public const MICHAELIS_MENTEN = 'michaelis_menten';

    /** @var string Standard curve of an immunoassay. */
    public const ELISA = 'elisa';

    /** @var int Number of steps the standard curve is drawn with. */
    private const CURVE_STEPS = 60;

    /** @var bool Whether this is an ELISA. */
    public readonly bool $iselisa;

    /** @var string Label of the x axis. */
    public readonly string $xlabel;

    /** @var string Label of the y axis. */
    public readonly string $ylabel;

    /** @var float[] Concentrations of the points, ascending. */
    public readonly array $concentrations;

    /** @var array[] Series with label and points ([x, y]). */
    public readonly array $series;

    /** @var array<string, quantity> Numbers to find, by id. */
    public readonly array $quantities;

    /**
     * Read a checked definition.
     *
     * @param array $definition Definition.
     */
    public function __construct(array $definition) {
        $this->iselisa = $definition['subtype'] === self::ELISA;
        [$xlabel, $ylabel] = $this->iselisa ? ['axis:concentration', 'axis:absorbance'] : ['axis:substrate', 'axis:rate'];
        $this->xlabel = trim($definition['x_label'] ?? get_string($xlabel, 'qtype_unibio'));
        $this->ylabel = trim($definition['y_label'] ?? get_string($ylabel, 'qtype_unibio'));
        $concentrations = array_map('floatval', $definition['concentrations']);
        sort($concentrations);
        $this->concentrations = $concentrations;
        [$this->series, $this->quantities] = $this->iselisa
            ? $this->read_samples($definition)
            : $this->read_curves($definition['curves']);
    }

    /**
     * Series and numbers of a Michaelis-Menten task.
     *
     * @param array[] $curves Curves of the definition.
     * @return array[] Series, then quantities by id.
     */
    private function read_curves(array $curves): array {
        $series = [];
        $quantities = [];
        foreach ($curves as $index => $curve) {
            $label = trim($curve['label']);
            $points = [];
            foreach ($this->concentrations as $x) {
                $points[] = [$x, self::significant($curve['vmax'] * $x / ($curve['km'] + $x))];
            }
            $series[] = ['label' => $label, 'points' => $points];
            foreach (['vmax' => 'y', 'km' => 'x'] as $kind => $axis) {
                $id = 'c' . ($index + 1) . $kind;
                $quantities[$id] = new quantity(
                    $id,
                    $label . ': ' . get_string($kind, 'qtype_unibio'),
                    $label,
                    get_string($kind, 'qtype_unibio'),
                    $axis,
                    $index,
                    null,
                    (float)$curve[$kind],
                    (float)($curve['tolerance'] ?? quantity::DEFAULT_TOLERANCE),
                    (float)($curve['weight'] ?? 1) / 2
                );
            }
        }
        return [$series, $quantities];
    }

    /**
     * Series and numbers of an ELISA task.
     *
     * @param array $definition Definition.
     * @return array[] Series, then quantities by id.
     */
    private function read_samples(array $definition): array {
        $points = [];
        foreach ($this->concentrations as $x) {
            $points[] = [$x, round(self::absorbance($definition['standard_curve'], $x), 3)];
        }
        $quantities = [];
        foreach ($definition['samples'] as $index => $sample) {
            $id = 's' . ($index + 1);
            $level = round(self::absorbance($definition['standard_curve'], (float)$sample['concentration']), 3);
            $a = ['label' => trim($sample['label']), 'axis' => $this->ylabel, 'level' => quantity::text($level)];
            $quantities[$id] = new quantity(
                $id,
                get_string('sample', 'qtype_unibio', $a),
                $a['label'],
                $a['level'],
                'x',
                0,
                $level,
                (float)$sample['concentration'],
                (float)($sample['tolerance'] ?? quantity::DEFAULT_TOLERANCE),
                (float)($sample['weight'] ?? 1)
            );
        }
        return [[['label' => get_string('standards', 'qtype_unibio'), 'points' => $points]], $quantities];
    }

    /**
     * Absorbance at a concentration, by the usual curve with four parameters.
     *
     * @param array $curve Entry "standard_curve" of the definition.
     * @param float $concentration Concentration.
     * @return float
     */
    public static function absorbance(array $curve, float $concentration): float {
        return $curve['bottom']
            + ($curve['top'] - $curve['bottom']) / (1 + ($curve['ec50'] / $concentration) ** $curve['slope']);
    }

    /**
     * Points along the standard curve, at equal steps of a logarithmic axis.
     *
     * @param array $curve Entry "standard_curve" of the definition.
     * @return float[][]
     */
    public function standard_curve(array $curve): array {
        $first = $this->concentrations[0];
        $ratio = max($this->concentrations) / $first;
        $points = [];
        for ($i = 0; $i <= self::CURVE_STEPS; $i++) {
            $x = $first * $ratio ** ($i / self::CURVE_STEPS);
            $points[] = [self::significant($x, 5), round(self::absorbance($curve, $x), 4)];
        }
        return $points;
    }

    /**
     * Round to a number of digits.
     *
     * @param float $value Number above 0.
     * @param int $digits Digits that count.
     * @return float
     */
    private static function significant(float $value, int $digits = 3): float {
        return round($value, $digits - 1 - (int)floor(log10($value)));
    }
}
