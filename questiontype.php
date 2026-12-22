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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');

/**
 * Loads, saves, imports and exports biology questions.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unibio extends question_type {
    /** @var array<string, string|int|float|null> Columns of the options table with the values used when one is missing. */
    public const OPTION_FIELDS = [
        'biomode' => 'sequence',
        'canvaswidth' => 800,
        'canvasheight' => 600,
        'definition' => '',
        'rules' => null,
        'cascadegrading' => 0,
        'negativepenalty' => 0,
        'obfuscateimage' => 1,
    ];

    #[\Override]
    public function extra_question_fields() {
        return ['qtype_unibio_options', ...array_keys(self::OPTION_FIELDS)];
    }

    #[\Override]
    public function save_defaults_for_new_questions(stdClass $fromform): void {
        parent::save_defaults_for_new_questions($fromform);
        if (isset($fromform->cascadegrading)) {
            $this->set_default_value('cascadegrading', (string)$fromform->cascadegrading);
        }
    }

    #[\Override]
    public function save_question_options($question) {
        // Imports and web services get here without the checks of the form.
        $problems = [
            ...definition_check::definition($question->definition ?? null),
            ...definition_check::rules($question->rules ?? null, $question->definition ?? null),
        ];
        if ($problems) {
            return (object)['error' => implode(' ', $problems)];
        }
        // The definition names its mode; the column is a copy for reports.
        $question->biomode = json::decode($question->definition)['mode'];
        $question->rules = trim((string)($question->rules ?? '')) === '' ? null : $question->rules;
        parent::save_question_options($question);
        $this->save_hints($question);
        return true;
    }

    #[\Override]
    public function get_random_guess_score($questiondata) {
        return 0;
    }

    #[\Override]
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (($data['@']['type'] ?? '') !== $this->name()) {
            return false;
        }
        $question = $format->import_headers($data);
        $question->qtype = $this->name();
        foreach (self::OPTION_FIELDS as $field => $default) {
            $question->$field = $format->getpath($data, ['#', $field, 0, '#'], $default);
        }
        $format->import_hints($question, $data);
        return $question;
    }
}
