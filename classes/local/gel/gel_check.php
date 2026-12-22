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

namespace qtype_unibio\local\gel;

use qtype_unibio\local\label;
use qtype_unibio\local\part;

/**
 * Finds problems in the definition of a gel.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gel_check {
    /** @var int[] Shortest and longest distance from the wells to the dye front. */
    private const LENGTH = [100, 1000];

    /** @var int Largest fragment in base pairs. */
    private const MAX_SIZE = 1000000;

    /** @var int Most lanes. */
    private const MAX_LANES = 12;

    /** @var int[] Smallest and largest tolerance. */
    private const TOLERANCE = [1, 50];

    /**
     * Problems in a definition.
     *
     * @param array $definition Decoded definition.
     * @return string[]
     */
    public static function problems(array $definition): array {
        if (!self::is_calibration($definition['gel_calibration'] ?? null)) {
            $limits = ['min' => self::LENGTH[0], 'max' => self::LENGTH[1], 'size' => self::MAX_SIZE];
            return [self::message('gelcalibration', $limits)];
        }
        $lanes = $definition['lanes'] ?? null;
        if (!is_array($lanes) || !array_is_list($lanes) || !$lanes || count($lanes) > self::MAX_LANES) {
            return [self::message('lanes', self::MAX_LANES)];
        }
        $problems = self::lane_problems($lanes, $definition['gel_calibration']);
        if ($problems) {
            return $problems;
        }
        $task = new gel_task($definition);
        return $task->open_lanes() ? self::close_bands($task) : [self::message('lanesgiven')];
    }

    /**
     * Problems in the lanes, each on its own.
     *
     * @param array $lanes Lanes.
     * @param array $calibration Scale of the gel.
     * @return string[]
     */
    private static function lane_problems(array $lanes, array $calibration): array {
        $problems = [];
        foreach ($lanes as $index => $lane) {
            $problem = self::lane_problem($lane, $calibration);
            if ($problem !== null) {
                $problems[] = self::message('lane', ['number' => $index + 1, 'problem' => $problem]);
            }
        }
        return $problems;
    }

    /**
     * Whether a value describes the scale of a gel.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function is_calibration(mixed $value): bool {
        foreach (['well_y', 'dye_front_y', 'bp_min', 'bp_max'] as $entry) {
            if (!is_array($value) || !is_int($value[$entry] ?? null) || $value[$entry] < 0) {
                return false;
            }
        }
        $length = $value['dye_front_y'] - $value['well_y'];
        return $length >= self::LENGTH[0] && $length <= self::LENGTH[1]
            && $value['bp_min'] >= 1 && $value['bp_min'] < $value['bp_max'] && $value['bp_max'] <= self::MAX_SIZE;
    }

    /**
     * The first problem of a lane.
     *
     * @param mixed $lane Lane.
     * @param array $calibration Scale of the gel.
     * @return string|null
     */
    private static function lane_problem(mixed $lane, array $calibration): ?string {
        if (!is_array($lane) || !label::is_valid($lane['label'] ?? $lane['lane_id'] ?? null)) {
            return self::message('lanelabel', label::MAX_LENGTH);
        }
        $given = $lane['readonly'] ?? false;
        if (!is_bool($given)) {
            return self::message('readonly');
        }
        $entry = $given ? 'bands_bp' : 'expected_bands_bp';
        // A lane that is shown can be empty, such as a control.
        if (!self::is_band_list($lane[$entry] ?? null, $given ? 0 : 1, $calibration)) {
            return self::message('lanebands', [
                'entry' => $entry,
                'count' => gel_task::MAX_BANDS,
                'min' => $calibration['bp_min'],
                'max' => $calibration['bp_max'],
            ]);
        }
        return self::grading_problem($lane);
    }

    /**
     * The first problem in how a lane is graded.
     *
     * @param array $lane Lane.
     * @return string|null
     */
    private static function grading_problem(array $lane): ?string {
        $tolerance = $lane['tolerance_px'] ?? self::TOLERANCE[0];
        if (!(is_int($tolerance) || is_float($tolerance)) || $tolerance < self::TOLERANCE[0] || $tolerance > self::TOLERANCE[1]) {
            return self::message('lanetolerance', ['min' => self::TOLERANCE[0], 'max' => self::TOLERANCE[1]]);
        }
        return part::is_weight($lane['weight'] ?? 1) ? null : self::message('weight');
    }

    /**
     * Whether a value is a list of fragments that fit on the gel.
     *
     * @param mixed $value Value.
     * @param int $min Fewest fragments.
     * @param array $calibration Scale of the gel.
     * @return bool
     */
    private static function is_band_list(mixed $value, int $min, array $calibration): bool {
        if (!is_array($value) || !array_is_list($value) || count($value) < $min || count($value) > gel_task::MAX_BANDS) {
            return false;
        }
        $fits = static fn(mixed $size): bool => is_int($size)
            && $size >= $calibration['bp_min'] && $size <= $calibration['bp_max'];
        return count(array_filter($value, $fits)) === count($value);
    }

    /**
     * Bands so close to each other that one mark of a student would count for both.
     *
     * @param gel_task $task Task.
     * @return string[]
     */
    private static function close_bands(gel_task $task): array {
        $problems = [];
        foreach ($task->open_lanes() as $lane) {
            foreach (array_slice($lane->bands, 1) as $index => $small) {
                $large = $lane->bands[$index];
                $distance = $task->distance($small) - $task->distance($large);
                if ($distance <= 2 * $lane->tolerance) {
                    $problems[] = self::message('bandsclose', [
                        'lane' => $lane->label,
                        'large' => $large,
                        'small' => $small,
                        'distance' => round($distance, 1),
                    ]);
                }
            }
        }
        return $problems;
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
