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
use qtype_unibio\local\editor\access;
use qtype_unibio\local\editor\template_library;
use qtype_unibio\local\json;

/**
 * Takes a template for the question in the editor.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class use_template extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question category'),
            'name' => new external_value(PARAM_ALPHANUMEXT, 'Name of the template'),
            'draftid' => new external_value(PARAM_INT, 'Draft area of the images'),
        ]);
    }

    /**
     * Copy the image of a template into the draft area and return its definition.
     *
     * @param int $contextid Context of the question category.
     * @param string $name Name of the template.
     * @param int $draftid Draft area of the images.
     * @return array Result.
     */
    public static function execute(int $contextid, string $name, int $draftid): array {
        $params = ['contextid' => $contextid, 'name' => $name, 'draftid' => $draftid];
        $params = self::validate_parameters(self::execute_parameters(), $params);
        access::require_author($params['contextid']);
        return ['definition' => json::encode(template_library::take($params['name'], $params['draftid']), true)];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure(['definition' => new external_value(PARAM_RAW, 'Definition as JSON')]);
    }
}
