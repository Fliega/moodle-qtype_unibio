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

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalNotNeeded
// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

/**
 * Selectors for the drawings of the biology question type.
 *
 * @package    qtype_unibio
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_qtype_unibio extends behat_base {
    /**
     * Named selectors of this plugin.
     *
     * Item: a base, an amino acid or a region in a drawing, by what screen readers say about it.
     * Group: a set of tiles, by its name.
     * Picture: an uploaded image in a drawing, by its number.
     *
     * @return behat_component_named_selector[]
     */
    public static function get_exact_named_selectors(): array {
        return [
            new behat_component_named_selector('Item', [".//*[contains(@class, 'qtubio-item')][@aria-label = %locator%]"]),
            new behat_component_named_selector('Group', [".//*[@role = 'group'][@aria-label = %locator%]"]),
            new behat_component_named_selector('Picture', [".//*[@data-qtubio-picture = %locator%]"]),
        ];
    }
}
