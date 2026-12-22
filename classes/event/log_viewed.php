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

namespace qtype_unibio\event;

/**
 * Somebody looked at the interaction log of an attempt.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class log_viewed extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'question_attempts';
    }

    /**
     * Create the event.
     *
     * @param \question_attempt $qa Attempt at the question.
     * @param \context $context Context of the activity.
     * @param int $userid User who made the attempt.
     * @return self
     */
    public static function from_attempt(\question_attempt $qa, \context $context, int $userid): self {
        return self::create([
            'objectid' => $qa->get_database_id(),
            'context' => $context,
            'relateduserid' => $userid,
            'other' => ['usageid' => (int)$qa->get_usage_id(), 'slot' => (int)$qa->get_slot()],
        ]);
    }

    #[\Override]
    public static function get_name() {
        return get_string('event:logviewed', 'qtype_unibio');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '$this->userid' viewed the interaction log of the user with id '$this->relateduserid' in the "
            . "question attempt with id '$this->objectid'.";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/question/type/unibio/log.php', $this->other);
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid, $this->other['usageid'], $this->other['slot'])) {
            throw new \coding_exception('The related user, the usage and the slot must be set.');
        }
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'question_attempts', 'restore' => self::NOT_MAPPED];
    }

    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
