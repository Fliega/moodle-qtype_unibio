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

/**
 * A gel with lanes to fill in.
 *
 * Positions are distances from the wells. The distance a fragment moves falls with the logarithm of its size.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class gel_task {
    /** @var int Most bands a student can put into a lane. */
    public const MAX_BANDS = 20;

    /** @var int Distance from the wells to the dye front. */
    public readonly int $length;

    /** @var array<string, lane> Lanes by id, from left to right. */
    public readonly array $lanes;

    /** @var int Size of the smallest fragment, which moves as far as the dye front. */
    private readonly int $smallest;

    /** @var int Size of the largest fragment, which stays at the wells. */
    private readonly int $largest;

    /**
     * Read a checked definition.
     *
     * @param array $definition Definition.
     */
    public function __construct(array $definition) {
        $calibration = $definition['gel_calibration'];
        $this->length = $calibration['dye_front_y'] - $calibration['well_y'];
        $this->smallest = $calibration['bp_min'];
        $this->largest = $calibration['bp_max'];
        $lanes = [];
        foreach ($definition['lanes'] as $index => $data) {
            $lane = new lane($data, $index + 1);
            $lanes[$lane->id] = $lane;
        }
        $this->lanes = $lanes;
    }

    /**
     * Lanes the student fills in.
     *
     * @return array<string, lane>
     */
    public function open_lanes(): array {
        return array_filter($this->lanes, static fn(lane $lane): bool => !$lane->given);
    }

    /**
     * How far a fragment moves.
     *
     * @param int $size Size in base pairs.
     * @return float Distance from the wells.
     */
    public function distance(int $size): float {
        return $this->length * log($this->largest / $size) / log($this->largest / $this->smallest);
    }

    /**
     * About how large a fragment at some distance is.
     *
     * @param int $distance Distance from the wells.
     * @return int Size in base pairs, rounded to three digits.
     */
    public function size(int $distance): int {
        $size = $this->largest * ($this->smallest / $this->largest) ** ($distance / $this->length);
        return (int)round($size, min(0, 2 - (int)floor(log10($size))));
    }

    /**
     * Read the bands of a lane from an answer.
     *
     * @param mixed $value Value from the browser, such as "120, 245".
     * @return int[] Different distances from the wells, sorted.
     */
    public function read_bands(mixed $value): array {
        if (!is_string($value) || !preg_match('/^[\d\s,;.]+$/D', $value)) {
            return [];
        }
        // Somebody who measures writes 142.5. The comma separates two bands.
        preg_match_all('/\d+(?:\.\d+)?/', $value, $found);
        $bands = array_filter($found[0], fn(string $number): bool => (float)$number <= $this->length);
        $bands = array_unique(array_map(static fn(string $number): int => (int)round((float)$number), $bands));
        sort($bands);
        return array_slice($bands, 0, self::MAX_BANDS);
    }
}
