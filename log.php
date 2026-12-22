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
 * Shows the interaction log of an attempt.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unibio\event\log_viewed;
use qtype_unibio\local\attempt_access;
use qtype_unibio\local\log\replay;

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/questionlib.php');

$usageid = required_param('usageid', PARAM_INT);
$slot = required_param('slot', PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);

require_login();
$url = new moodle_url('/question/type/unibio/log.php', ['usageid' => $usageid, 'slot' => $slot]);
$PAGE->set_context(context_system::instance());
$PAGE->set_url($url);
$attempt = isguestuser() ? null : attempt_access::find($usageid, $slot);
if ($attempt === null) {
    throw new moodle_exception('error:lognotfound', 'qtype_unibio');
}
if ($attempt['context'] instanceof context_module) {
    [$course, $cm] = get_course_and_cm_from_cmid($attempt['context']->instanceid);
    require_login($course, false, $cm);
} else {
    $PAGE->set_context($attempt['context']);
}
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('log', 'qtype_unibio'));
$PAGE->set_heading(get_string('log', 'qtype_unibio'));

$qa = question_engine::load_questions_usage_by_activity($usageid)->get_question_attempt($slot);
log_viewed::from_attempt($qa, $attempt['context'], (int)$attempt['user']->id)->trigger();

echo $OUTPUT->header();
echo $PAGE->get_renderer('qtype_unibio')->log($qa, $attempt, new replay((int)$qa->get_database_id()), max(0, $page));
echo $OUTPUT->footer();
