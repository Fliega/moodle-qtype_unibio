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

namespace qtype_unibio\local;

/**
 * Repeatable random numbers.
 *
 * A 32-bit xorshift generator in plain PHP, so that a variant is the same on every PHP version and platform.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class deterministic_rng {
    /** @var int State; never 0, because the generator would stay there. */
    private int $state;

    /**
     * Create a generator.
     *
     * @param int $seed Seed; only the lower 32 bits count.
     */
    public function __construct(int $seed) {
        $this->state = ($seed & 0xFFFFFFFF) ?: 2463534242;
    }

    /**
     * The next number.
     *
     * @param int $min Smallest possible number.
     * @param int $max Largest possible number.
     * @return int
     */
    public function next_int(int $min, int $max): int {
        if ($max < $min) {
            throw new \coding_exception('The largest number is below the smallest.');
        }
        $x = $this->state;
        $x ^= ($x << 13) & 0xFFFFFFFF;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & 0xFFFFFFFF;
        $this->state = $x;
        return $min + ($x % ($max - $min + 1));
    }

    /**
     * Pick one item of a list.
     *
     * @param array $items List with at least one item.
     * @return mixed
     */
    public function pick(array $items): mixed {
        return $items[$this->next_int(0, count($items) - 1)];
    }
}
