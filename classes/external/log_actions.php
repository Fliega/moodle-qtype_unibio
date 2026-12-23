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
use qtype_unibio\local\log\interaction_log;

/**
 * Web service with which the browser of a student reports what the student did in a question.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class log_actions extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'usageid' => new external_value(PARAM_INT, 'Id of the question usage'),
            'slot' => new external_value(PARAM_INT, 'Slot of the question'),
            'page' => new external_value(PARAM_ALPHANUM, 'Random name of the page view, 20 characters at most'),
            'batch' => new external_value(PARAM_INT, 'Number of the batch in this page view, from 1'),
            'sent' => new external_value(PARAM_INT, 'Time in the browser when it sent the batch, in milliseconds'),
            'actions' => new external_multiple_structure(new external_single_structure([
                'time' => new external_value(PARAM_INT, 'Time in the browser, in milliseconds'),
                'kind' => new external_value(PARAM_ALPHA, 'Kind of the action'),
                'field' => new external_value(PARAM_ALPHANUMEXT, 'Field that changed, or empty'),
                'value' => new external_value(PARAM_RAW, 'New value of the field, or the whole answer as JSON'),
            ])),
        ]);
    }

    /**
     * Store a batch of actions.
     *
     * @param int $usageid Id of the question usage.
     * @param int $slot Slot of the question.
     * @param string $page Random name of the page view.
     * @param int $batch Number of the batch in this page view.
     * @param int $sent Time in the browser.
     * @param array $actions Actions.
     */
    public static function execute(int $usageid, int $slot, string $page, int $batch, int $sent, array $actions): void {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), [
            'usageid' => $usageid,
            'slot' => $slot,
            'page' => $page,
            'batch' => $batch,
            'sent' => $sent,
            'actions' => $actions,
        ]);
        $inrange = $params['batch'] >= 1 && $params['batch'] <= interaction_log::MAX_BATCHES;
        foreach ([$params['sent'], ...array_column($params['actions'], 'time')] as $time) {
            $inrange = $inrange && abs($time) <= interaction_log::MAX_TIME;
        }
        if (!preg_match('/^.{1,20}$/', $params['page']) || !$inrange) {
            throw new \invalid_parameter_exception('The page, the batch or the time is out of range.');
        }
        $contextid = $DB->get_field('question_usages', 'contextid', ['id' => $params['usageid']], MUST_EXIST);
        self::validate_context(\context::instance_by_id((int)$contextid));
        interaction_log::add(...$params);
    }

    /**
     * Nothing is returned.
     *
     * @return null
     */
    public static function execute_returns() {
        return null;
    }
}
