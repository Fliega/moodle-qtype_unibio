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
 * Score of one part of a response.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class part {
    /** @var int Largest weight in a definition. */
    private const MAX_WEIGHT = 1000;

    /**
     * Create a part.
     *
     * @param string $label Name of the part for people.
     * @param float $score Score from 0 to 1.
     * @param float $weight Weight in the question; 0 only for wrong additions, see {@see part::extra()}.
     * @param bool $carried Whether the part was graded on the basis of the student's own earlier step.
     * @param string $feedback Feedback of the teacher on this part as plain text.
     * @param float $deduction Deducted for a wrong addition, in units of the weight.
     */
    public function __construct(
        /** @var string Name of the part for people. */
        public readonly string $label,
        /** @var float Score from 0 to 1. */
        public readonly float $score,
        /** @var float Weight in the question. */
        public readonly float $weight,
        /** @var bool Whether an earlier error was carried forward. */
        public readonly bool $carried = false,
        /** @var string Feedback of the teacher as plain text. */
        public readonly string $feedback = '',
        /** @var float Deducted for a wrong addition, in units of the weight. */
        public readonly float $deduction = 0.0,
    ) {
    }

    /**
     * Something the student added that does not belong to the answer.
     *
     * @param string $label Name of the part for people.
     * @param float $deduction Deduction in units of the weight.
     * @param string $feedback Feedback of the teacher.
     * @return self
     */
    public static function extra(string $label, float $deduction, string $feedback = ''): self {
        return new self($label, 0.0, 0.0, false, $feedback, $deduction);
    }

    /**
     * Whether a value from a definition can be used as a weight.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function is_weight(mixed $value): bool {
        return (is_int($value) || is_float($value)) && $value > 0 && $value <= self::MAX_WEIGHT;
    }

    /**
     * Weighted mean of several parts, less the deductions.
     *
     * @param part[] $parts Parts.
     * @return float From 0 to 1.
     */
    public static function fraction(array $parts): float {
        $total = 0.0;
        $sum = 0.0;
        foreach ($parts as $part) {
            $total += $part->weight;
            $sum += $part->weight * $part->score - $part->deduction;
        }
        // Rounding keeps a perfect response at exactly 1.
        return $total > 0 ? max(0.0, min(1.0, round($sum / $total, 7))) : 0.0;
    }
}
