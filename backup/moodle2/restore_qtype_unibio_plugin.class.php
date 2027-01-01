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
use qtype_unibio\local\image\watermark;
use qtype_unibio\local\json;
use qtype_unibio\local\starter;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/moodle2/restore_qtype_extrafields_plugin.class.php');

/**
 * Restores the settings of biology questions. Responses contain no ids, so they need no recoding.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_qtype_unibio_plugin extends restore_qtype_extrafields_plugin {
    /**
     * Restore the settings of a question.
     *
     * A backup is a file that anybody can edit, so the settings get the same checks as in the form.
     *
     * @param array $data Data from the backup.
     */
    public function process_unibio($data): void {
        $data = $this->checked((array)$data);
        $this->really_process_extra_question_fields($data);
    }

    /**
     * Replace settings the question cannot work with.
     *
     * @param array $data Data from the backup.
     * @return array Data that are safe to use.
     */
    private function checked(array $data): array {
        $data['rules'] = trim((string)($data['rules'] ?? '')) === '' ? null : $data['rules'];
        $problems = definition_check::definition($data['definition'] ?? null);
        if ($problems) {
            // Without a task the question cannot be opened, not even to correct it.
            $data['definition'] = json::encode(starter::definition());
            $data['rules'] = null;
        }
        $ruleproblems = definition_check::rules($data['rules'], $data['definition']);
        if ($ruleproblems) {
            $data['rules'] = null;
        }
        $penaltyproblems = definition_check::penalty($data['negativepenalty'] ?? 0);
        if ($penaltyproblems) {
            $data['negativepenalty'] = 0;
        }
        $data['biomode'] = json::decode($data['definition'])['mode'];
        $data['watermark'] = watermark::clean($data['watermark'] ?? null);
        $data = qtype_unibio::clean_settings($data);
        foreach ([...$problems, ...$ruleproblems, ...$penaltyproblems] as $problem) {
            $message = 'Biology question ' . $this->get_new_parentid('question') . ': settings were replaced. ' . $problem;
            $this->task->log($message, backup::LOG_WARNING);
        }
        return $data;
    }
}
