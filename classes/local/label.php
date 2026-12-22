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
 * Rules for the short texts of a definition that students see, such as labels and names.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class label {
    /** @var int Longest text in characters. */
    public const MAX_LENGTH = 60;

    /**
     * Whether a value is a short text.
     *
     * @param mixed $value Value.
     * @return bool
     */
    public static function is_valid(mixed $value): bool {
        return is_string($value) && trim($value) !== '' && \core_text::strlen($value) <= self::MAX_LENGTH;
    }

    /**
     * Whether a value is a list of short texts.
     *
     * @param mixed $value Value.
     * @param int $max Most entries.
     * @return bool
     */
    public static function is_list(mixed $value, int $max): bool {
        return is_array($value) && array_is_list($value) && count($value) <= $max
            && count(array_filter($value, self::is_valid(...))) === count($value);
    }
}
