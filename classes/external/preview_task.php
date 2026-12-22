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

namespace qtype_unibio\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use qtype_unibio\local\definition_check;
use qtype_unibio\local\editor\access;
use qtype_unibio\local\image\image_files;
use qtype_unibio\local\json;

/**
 * Checks a definition and shows the task as students will see it, before the question is saved.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preview_task extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question category'),
            'definition' => new external_value(PARAM_RAW, 'Definition as JSON'),
            'rules' => new external_value(PARAM_RAW, 'Rules for random variants as JSON; may be empty'),
            'draftid' => new external_value(PARAM_INT, 'Draft area of the images'),
            'showanswer' => new external_value(PARAM_BOOL, 'Whether to show the right answer'),
        ]);
    }

    /**
     * Check and show a task.
     *
     * @param int $contextid Context of the question category.
     * @param string $definition Definition as JSON.
     * @param string $rules Rules as JSON.
     * @param int $draftid Draft area of the images.
     * @param bool $showanswer Whether to show the right answer.
     * @return array Result.
     */
    public static function execute(int $contextid, string $definition, string $rules, int $draftid, bool $showanswer): array {
        global $CFG, $PAGE;
        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'definition' => $definition,
            'rules' => $rules,
            'draftid' => $draftid,
            'showanswer' => $showanswer,
        ]);
        access::require_author($params['contextid']);
        // The same checks as in the form.
        $problems = [
            ...definition_check::definition($params['definition']),
            ...definition_check::rules($params['rules'], $params['definition']),
        ];
        $problems = $problems ?: image_files::problems($params['definition'], $params['draftid']);
        $images = image_files::describe_draft($params['draftid']);
        $html = '';
        if (!$problems) {
            // Holds the base class of the renderer, which is not loaded in a web service request.
            require_once($CFG->dirroot . '/question/engine/lib.php');
            $html = $PAGE->get_renderer('qtype_unibio')->preview(
                json::decode($params['definition']),
                json::decode($params['rules']) ?? [],
                array_column($images, 'url', 'name'),
                $params['showanswer']
            );
        }
        return ['problems' => $problems, 'html' => $html, 'images' => $images];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'problems' => new external_multiple_structure(new external_value(PARAM_RAW, 'Message as plain text')),
            'html' => new external_value(PARAM_RAW, 'The task, empty if there are problems'),
            'images' => new external_multiple_structure(new external_single_structure([
                'name' => new external_value(PARAM_RAW, 'File name'),
                'url' => new external_value(PARAM_URL, 'Address'),
                'width' => new external_value(PARAM_INT, 'Width in pixels'),
                'height' => new external_value(PARAM_INT, 'Height in pixels'),
            ])),
        ]);
    }
}
