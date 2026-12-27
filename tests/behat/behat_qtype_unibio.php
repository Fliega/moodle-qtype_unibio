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

use Behat\Mink\Exception\ExpectationException;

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

    /**
     * Ends the session of the person, as a timeout does, while the page stays open.
     *
     * @When /^the session behind the biology page ends$/
     */
    public function the_session_ends(): void {
        global $CFG;
        $this->getSession()->setCookie('MoodleSession' . $CFG->sessioncookie, null);
    }

    /**
     * Empties the storage of the tab, as Moodle does at a new login since version 5.3.
     *
     * @When /^the browser tab forgets the biology page$/
     */
    public function the_tab_forgets(): void {
        $this->execute_script('window.sessionStorage.clear();');
    }

    /**
     * Presses a button when the session is over, and checks that the page stays with a message.
     *
     * Everything is one step: Behat takes an open message about an error for a failure of the step.
     *
     * @When /^I press "(?P<button>[^"]*)" after the session of the biology page has ended$/
     * @param string $button Text of the button.
     */
    public function i_press_after_the_session_has_ended(string $button): void {
        $this->the_session_ends();
        $this->find_button($button)->click();
        $message = $this->find('css', '.moodle-dialogue-exception');
        if (!str_contains($message->getText(), get_string('servicerequireslogin', 'webservice'))) {
            throw new ExpectationException('Another message: ' . $message->getText(), $this->getSession());
        }
        $this->find('css', '.moodle-dialogue-exception .closebutton')->click();
        // Moodle removes the closed window from the page a moment later.
        $this->ensure_element_does_not_exist('.moodle-dialogue-exception', 'css_element');
    }
}
