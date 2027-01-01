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
 * Finds the attempt that belongs to the code in a watermark.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unibio\local\attempt_access;
use qtype_unibio\local\image\attempt_code;

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/questionlib.php');

$code = optional_param('code', '', PARAM_TEXT);

require_login();
if (isguestuser()) {
    throw new require_login_exception('Guests cannot look up attempts.');
}
attempt_access::require_search();
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/question/type/unibio/trace.php');
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('trace', 'qtype_unibio'));
$PAGE->set_heading(get_string('trace', 'qtype_unibio'));

echo $OUTPUT->header();
echo $PAGE->get_renderer('qtype_unibio')->trace($code, trim($code) === '' ? null : attempt_code::find($code));
echo $OUTPUT->footer();
