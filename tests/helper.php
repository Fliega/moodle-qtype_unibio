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

use qtype_unibio\local\json;
use qtype_unibio\local\starter;

/**
 * Test questions of the biology question type.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unibio_test_helper extends question_test_helper {
    #[\Override]
    public function get_test_questions() {
        return ['gene', 'plasmid'];
    }

    /**
     * Form data of the gene question, which is the example new questions start with.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_gene(): stdClass {
        return (object)[
            'name' => 'Short gene',
            'questiontext' => ['text' => 'Transcribe and translate this gene.', 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => 'Read the codons from AUG.', 'format' => FORMAT_HTML],
            'defaultmark' => 1,
            'penalty' => 0.3333333,
            'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
            'definition' => json::encode(starter::definition(), true),
            'rules' => '',
            'cascadegrading' => 1,
            'hint' => [['text' => 'RNA has U instead of T.', 'format' => FORMAT_HTML]],
        ];
    }

    /**
     * Form data of a question with a plasmid map.
     *
     * @return stdClass
     */
    public function get_unibio_question_form_data_plasmid(): stdClass {
        $data = $this->get_unibio_question_form_data_gene();
        $data->name = 'Plasmid map';
        $data->questiontext['text'] = 'Label the map.';
        $data->definition = json::encode(self::plasmid(), true);
        $data->cascadegrading = 0;
        $data->hint = [];
        return $data;
    }

    /**
     * Definition of a plasmid map. It is made up; region 4 crosses the origin and its label is given.
     *
     * @return array
     */
    public static function plasmid(): array {
        return [
            'mode' => 'plasmid',
            'name' => 'pDemo',
            'length_bp' => 3000,
            'features' => [
                ['label' => 'AmpR', 'start_bp' => 1600, 'end_bp' => 2460, 'direction' => 'counterclockwise', 'weight' => 2],
                ['label' => 'lacZ', 'start_bp' => 2800, 'end_bp' => 200, 'direction' => 'clockwise', 'given' => true],
                ['label' => 'ori', 'start_bp' => 800, 'end_bp' => 1400],
                ['label' => 'EcoRI', 'start_bp' => 396],
            ],
            'distractor_labels' => ['TetR', 'BamHI'],
        ];
    }
}
