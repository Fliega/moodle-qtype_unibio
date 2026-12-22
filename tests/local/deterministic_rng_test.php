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

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\local\deterministic_rng::class)]
/**
 * Tests of the random numbers.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\local\deterministic_rng
 */
final class deterministic_rng_test extends \basic_testcase {
    public function test_sequence_is_the_published_one(): void {
        // First numbers of xorshift32 with the seed from Marsaglia's paper; 0 is replaced by that seed.
        foreach ([2463534242, 0, 1 << 32] as $seed) {
            $rng = new deterministic_rng($seed);
            $numbers = [$rng->next_int(0, 0xFFFFFFFF), $rng->next_int(0, 0xFFFFFFFF), $rng->next_int(0, 0xFFFFFFFF)];
            $this->assertSame([723471715, 2497366906, 2064144800], $numbers);
        }
    }

    public function test_numbers_stay_in_range_and_reach_both_ends(): void {
        $rng = new deterministic_rng(42);
        $seen = [];
        for ($i = 0; $i < 500; $i++) {
            $seen[$rng->next_int(-2, 3)] = true;
        }
        ksort($seen);
        $this->assertSame([-2, -1, 0, 1, 2, 3], array_keys($seen));
        $this->assertSame('only', $rng->pick(['only']));
        $this->expectException(\coding_exception::class);
        $rng->next_int(2, 1);
    }
}
