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
use core_external\external_single_structure;
use core_external\external_value;
use qtype_unibio\local\order_desk;

/**
 * Web service with which a student orders a test in a clinical case and gets its result.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class order_result extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'usageid' => new external_value(PARAM_INT, 'Id of the question usage'),
            'slot' => new external_value(PARAM_INT, 'Slot of the question'),
            'test' => new external_value(PARAM_ALPHANUM, 'Id of the test'),
        ]);
    }

    /**
     * Order a test.
     *
     * @param int $usageid Id of the question usage.
     * @param int $slot Slot of the question.
     * @param string $test Id of the test.
     * @return array Result.
     */
    public static function execute(int $usageid, int $slot, string $test): array {
        global $DB;
        $params = ['usageid' => $usageid, 'slot' => $slot, 'test' => $test];
        $params = self::validate_parameters(self::execute_parameters(), $params);
        $contextid = $DB->get_field('question_usages', 'contextid', ['id' => $params['usageid']], MUST_EXIST);
        self::validate_context(\context::instance_by_id((int)$contextid));
        return order_desk::order($params['usageid'], $params['slot'], $params['test']);
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'text' => new external_value(PARAM_RAW, 'Result as plain text'),
            'imageurl' => new external_value(PARAM_URL, 'Address of the image, empty if there is none'),
            'imagealt' => new external_value(PARAM_RAW, 'Text alternative of the image as plain text'),
        ]);
    }
}
