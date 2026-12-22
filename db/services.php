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

/**
 * Web services of the biology question type.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'qtype_unibio_log_actions' => [
        'classname' => \qtype_unibio\external\log_actions::class,
        'description' => 'Stores what a student did in a question.',
        'type' => 'write',
        'ajax' => true,
    ],
    'qtype_unibio_order_result' => [
        'classname' => \qtype_unibio\external\order_result::class,
        'description' => 'Orders a test in a clinical case and returns its result.',
        'type' => 'write',
        'ajax' => true,
    ],
    'qtype_unibio_preview_task' => [
        'classname' => \qtype_unibio\external\preview_task::class,
        'description' => 'Checks the definition of a question that is being edited and shows the task.',
        'type' => 'read',
        'ajax' => true,
    ],
    'qtype_unibio_use_template' => [
        'classname' => \qtype_unibio\external\use_template::class,
        'description' => 'Takes a template for a question that is being edited.',
        'type' => 'write',
        'ajax' => true,
    ],
];
