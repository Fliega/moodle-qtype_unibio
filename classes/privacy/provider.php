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

namespace qtype_unibio\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\transform;
use core_privacy\local\request\writer;

/**
 * Privacy information: the plugin stores a teacher's last used settings as preferences.
 *
 * Watermarks can show the name or number of the person who looks at an image. They are drawn for each request and not stored.
 *
 * Answers belong to the question engine, which exports and deletes them.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        foreach (['defaultmark', 'penalty', 'cascadegrading', 'obfuscateimage', 'watermark'] as $name) {
            $collection->add_user_preference('qtype_unibio_' . $name, 'privacy:preference:' . $name);
        }
        return $collection;
    }

    #[\Override]
    public static function export_user_preferences(int $userid) {
        self::export($userid, 'defaultmark', static fn(string $value): string => $value);
        self::export($userid, 'penalty', static fn(string $value): string => transform::percentage((float)$value));
        self::export($userid, 'cascadegrading', transform::yesno(...));
        self::export($userid, 'obfuscateimage', transform::yesno(...));
        self::export($userid, 'watermark', static fn(string $value): string => $value);
    }

    /**
     * Export one preference if the user has it.
     *
     * @param int $userid User id.
     * @param string $name Name without the plugin name.
     * @param callable $format Function that makes the stored value readable.
     */
    private static function export(int $userid, string $name, callable $format): void {
        $value = get_user_preferences('qtype_unibio_' . $name, null, $userid);
        if ($value !== null) {
            $description = get_string('privacy:preference:' . $name, 'qtype_unibio');
            writer::export_user_preference('qtype_unibio', $name, $format($value), $description);
        }
    }
}
