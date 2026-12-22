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
 * Settings for the whole site.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unibio\local\log\interaction_log;

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configcheckbox(
        'qtype_unibio/logenabled',
        new lang_string('logenabled', 'qtype_unibio'),
        new lang_string('logenabled_desc', 'qtype_unibio'),
        1
    ));
    $settings->add(new admin_setting_configduration(
        'qtype_unibio/logretention',
        new lang_string('logretention', 'qtype_unibio'),
        new lang_string('logretention_desc', 'qtype_unibio'),
        interaction_log::RETENTION,
        DAYSECS
    ));
}
