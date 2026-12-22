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

use qtype_unibio\local\definition_check;
use qtype_unibio\local\json;
use qtype_unibio\local\starter;

/**
 * Editing form of biology questions.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unibio_edit_form extends question_edit_form {
    #[\Override]
    protected function definition_inner($mform) {
        $mform->addElement('header', 'taskheader', get_string('taskheader', 'qtype_unibio'));
        $mform->setExpanded('taskheader');
        $this->add_json($mform, 'definition', 24);
        $mform->setDefault('definition', json::encode(starter::definition(), true));
        $mform->addRule('definition', null, 'required', null, 'client');
        $this->add_json($mform, 'rules', 3);

        $mform->addElement('selectyesno', 'cascadegrading', get_string('cascadegrading', 'qtype_unibio'));
        $mform->addHelpButton('cascadegrading', 'cascadegrading', 'qtype_unibio');
        $mform->setDefault('cascadegrading', $this->get_default_value('cascadegrading', 0));

        $this->add_interactive_settings();
    }

    /**
     * Add a field for JSON.
     *
     * @param MoodleQuickForm $mform Form.
     * @param string $name Field name, also the language string.
     * @param int $rows Height in lines.
     */
    private function add_json(MoodleQuickForm $mform, string $name, int $rows): void {
        $attributes = ['rows' => $rows, 'cols' => 100, 'class' => 'text-monospace font-monospace', 'spellcheck' => 'false'];
        $mform->addElement('textarea', $name, get_string($name, 'qtype_unibio'), $attributes);
        $mform->setType($name, PARAM_RAW);
        $mform->addHelpButton($name, $name, 'qtype_unibio');
    }

    #[\Override]
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        $question = $this->data_preprocessing_hints($question);
        foreach (['definition', 'rules', 'cascadegrading'] as $field) {
            if (isset($question->options->$field)) {
                $question->$field = $question->options->$field;
            }
        }
        return $question;
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $found = [
            'definition' => definition_check::definition($data['definition']),
            'rules' => definition_check::rules($data['rules'], $data['definition']),
        ];
        foreach (array_filter($found) as $field => $problems) {
            $errors[$field] = implode('<br>', array_map('s', $problems));
        }
        return $errors;
    }

    #[\Override]
    public function qtype() {
        return 'unibio';
    }
}
