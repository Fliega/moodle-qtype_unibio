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
 * Example that new questions start with.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class starter {
    /**
     * A short gene to transcribe and translate.
     *
     * @return array Definition.
     */
    public static function definition(): array {
        return [
            'mode' => 'sequence',
            'subtype' => 'transcription_translation',
            'template_dna_3_to_5' => 'TACGGCATGTTACGAATT',
            'steps' => [
                [
                    'step_id' => 'mrna_strand',
                    'polarity' => '5_to_3',
                    'expected_sequence' => 'AUGCCGUACAAUGCUUAA',
                    'weight' => 0.5,
                    'cascade_target' => 'polypeptide_chain',
                ],
                [
                    'step_id' => 'polypeptide_chain',
                    'expected_sequence' => ['Met', 'Pro', 'Tyr', 'Asn', 'Ala', 'STOP'],
                    'weight' => 0.5,
                    'cascade_from' => 'mrna_strand',
                ],
            ],
        ];
    }
}
