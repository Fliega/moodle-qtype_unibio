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

use qtype_unibio\local\attempt_access;
use qtype_unibio\local\definition_check;
use qtype_unibio\local\image\image_files;
use qtype_unibio\local\image\painter;
use qtype_unibio\local\image\watermark;
use qtype_unibio\local\json;
use qtype_unibio\local\starter;

/**
 * Editing form of biology questions.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unibio_edit_form extends question_edit_form {
    /** @var float Deduction for wrong additions in new questions. Without one, drawing every possible edge would pay. */
    private const DEFAULT_PENALTY = 0.5;

    #[\Override]
    protected function definition_inner($mform) {
        global $PAGE;
        $mform->addElement('header', 'taskheader', get_string('taskheader', 'qtype_unibio'));
        $mform->setExpanded('taskheader');
        // The editor reads and writes the fields below it. Without JavaScript, only those are shown.
        $editor = $PAGE->get_renderer('qtype_unibio')->editor((int)$this->context->id, empty($this->question->id));
        $mform->addElement('html', $editor);
        $this->add_json($mform, 'definition', 24);
        $mform->setDefault('definition', json::encode(starter::definition(), true));
        $mform->addRule('definition', null, 'required', null, 'client');
        $mform->addElement('filemanager', 'images', get_string('images', 'qtype_unibio'), null, image_files::options());
        $mform->addHelpButton('images', 'images', 'qtype_unibio');
        $this->add_json($mform, 'rules', 3);
        $this->add_image_protection($mform);

        $mform->addElement('selectyesno', 'cascadegrading', get_string('cascadegrading', 'qtype_unibio'));
        $mform->addHelpButton('cascadegrading', 'cascadegrading', 'qtype_unibio');
        $mform->setDefault('cascadegrading', $this->get_default_value('cascadegrading', 0));

        $mform->addElement('float', 'negativepenalty', get_string('negativepenalty', 'qtype_unibio'), ['size' => 5]);
        $mform->addHelpButton('negativepenalty', 'negativepenalty', 'qtype_unibio');
        $mform->setDefault('negativepenalty', self::DEFAULT_PENALTY);

        $mform->addElement('selectyesno', 'interactionlog', get_string('interactionlog', 'qtype_unibio'));
        $mform->addHelpButton('interactionlog', 'interactionlog', 'qtype_unibio');
        $mform->setDefault('interactionlog', $this->get_default_value('interactionlog', 0));

        $this->add_interactive_settings();
    }

    /**
     * Add the settings for the protection of images.
     *
     * @param MoodleQuickForm $mform Form.
     */
    private function add_image_protection(MoodleQuickForm $mform): void {
        $mform->addElement('selectyesno', 'obfuscateimage', get_string('obfuscateimage', 'qtype_unibio'));
        $mform->addHelpButton('obfuscateimage', 'obfuscateimage', 'qtype_unibio');
        $mform->setDefault('obfuscateimage', $this->get_default_value('obfuscateimage', 1));
        $boxes = [];
        foreach (watermark::ITEMS as $item) {
            $boxes[] = $mform->createElement('advcheckbox', $item, '', get_string('watermark:' . $item, 'qtype_unibio'));
        }
        if (attempt_access::can_search()) {
            $link = html_writer::link(
                new moodle_url('/question/type/unibio/trace.php'),
                get_string('trace', 'qtype_unibio'),
                ['target' => '_blank']
            );
            $boxes[] = $mform->createElement('static', 'trace', '', $link);
        }
        $mform->addGroup($boxes, 'watermark', get_string('watermark', 'qtype_unibio'), ' ');
        $mform->addHelpButton('watermark', 'watermark', 'qtype_unibio');
        $mform->setDefault('watermark', watermark::checkboxes($this->get_default_value('watermark', '')));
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
        foreach (['definition', 'rules', 'cascadegrading', 'negativepenalty', 'obfuscateimage', 'interactionlog'] as $field) {
            if (isset($question->options->$field)) {
                $question->$field = $question->options->$field;
            }
        }
        if (isset($question->options)) {
            $question->watermark = watermark::checkboxes($question->options->watermark ?? null);
        }
        $draftid = file_get_submitted_draft_itemid('images');
        file_prepare_draft_area(
            $draftid,
            $this->context->id,
            image_files::COMPONENT,
            image_files::AREA,
            empty($question->id) ? null : (int)$question->id,
            image_files::options()
        );
        $question->images = $draftid;
        return $question;
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $found = [
            'definition' => definition_check::definition($data['definition']),
            'rules' => definition_check::rules($data['rules'], $data['definition']),
            'negativepenalty' => definition_check::penalty($data['negativepenalty']),
        ];
        if (!$found['definition']) {
            $found['images'] = image_files::problems($data['definition'], (int)$data['images']);
        }
        if (!painter::can_write() && watermark::clean($data['watermark'] ?? null) !== null) {
            $found['watermark'] = [get_string('error:watermark', 'qtype_unibio')];
        }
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
