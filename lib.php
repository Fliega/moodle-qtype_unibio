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
 * Callbacks of the biology question type.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unibio\local\image\image_files;

/**
 * Send an image of a question.
 *
 * The address has the neutral name of the image. Whether the user may see it is decided by the activity and by
 * {@see qtype_unibio_question::check_file_access()}.
 *
 * @param stdClass $course Course.
 * @param stdClass|null $cm Course module.
 * @param context $context Context of the question.
 * @param string $filearea File area.
 * @param array $args Usage id, slot, question id and neutral file name.
 * @param bool $forcedownload Whether the browser has to save the file.
 * @param array $options Options for sending the file.
 */
function qtype_unibio_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $CFG;
    require_once($CFG->libdir . '/questionlib.php');
    if ($filearea !== image_files::AREA || count($args) !== 4) {
        send_file_not_found();
    }
    $publicname = $args[3];
    $filename = image_files::stored_filename((int)$args[2], $publicname);
    if ($filename === null) {
        send_file_not_found();
    }
    $args[3] = $filename;
    // Without this, the name of the teacher's file would be in the headers.
    $options['filename'] = $publicname;
    question_pluginfile($course, $context, image_files::COMPONENT, $filearea, $args, $forcedownload, $options);
}
