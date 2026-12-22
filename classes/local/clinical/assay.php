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

namespace qtype_unibio\local\clinical;

/**
 * One test a student can order in a clinical case.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assay {
    /**
     * Create an assay.
     *
     * @param string $id Name in orders. It says nothing about the result.
     * @param string $name Name for students.
     * @param float $cost Share of the grade it costs if it is not needed.
     * @param bool $required Whether the diagnosis needs it.
     * @param float $weight Weight of ordering a required test.
     * @param string $result Result as plain text.
     */
    public function __construct(
        /** @var string Name in orders. */
        public readonly string $id,
        /** @var string Name for students. */
        public readonly string $name,
        /** @var float Share of the grade it costs if it is not needed. */
        public readonly float $cost,
        /** @var bool Whether the diagnosis needs it. */
        public readonly bool $required,
        /** @var float Weight of ordering a required test. */
        public readonly float $weight,
        /** @var string Result as plain text. */
        public readonly string $result,
    ) {
    }
}
