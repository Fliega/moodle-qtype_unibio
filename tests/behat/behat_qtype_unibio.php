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
 * @copyright  2026 Fliega {@link http://fliega.com}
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
     * Makes the copies of answers newer than now, as if somebody had corrected a clock that was fast.
     *
     * @When /^the clock of the computer is set back by "(?P<hours>\d+)" hours on the biology page$/
     * @param string $hours Hours.
     */
    public function the_clock_is_set_back(string $hours): void {
        $this->execute_script("window.qtypeclock = false;
            const change = (data) => {
                data.time += $hours * 3600000;
                return data;
            };
            Object.keys(sessionStorage).filter((key) => /^qtype_unibio.*[|]/.test(key)).forEach((key) => {
                const entry = JSON.parse(sessionStorage.getItem(key));
                if (entry.data?.time) {
                    change(entry.data);
                    sessionStorage.setItem(key, JSON.stringify(entry));
                }
            });
            const request = indexedDB.open('qtype_unibio', 1);
            request.onsuccess = () => {
                const transaction = request.result.transaction('answers', 'readwrite');
                transaction.objectStore('answers').openCursor().onsuccess = (event) => {
                    const cursor = event.target.result;
                    if (cursor) {
                        change(cursor.value.data);
                        cursor.update(cursor.value);
                        cursor.continue();
                    }
                };
                transaction.oncomplete = () => {
                    request.result.close();
                    window.qtypeclock = true;
                };
            };");
        if (!$this->getSession()->wait(self::get_timeout() * 1000, 'window.qtypeclock')) {
            throw new ExpectationException('The copies in the browser could not be changed.', $this->getSession());
        }
    }

    /**
     * Empties the first answer of an attempt that is open, as if the student did it on another device.
     *
     * @Given /^"(?P<username>[^"]*)" empties the biology answer on another device(?P<auto> without leaving the page)?$/
     * @param string $username Username.
     * @param string $auto Not empty if the quiz only saves the answer automatically.
     */
    public function empties_the_answer_elsewhere(string $username, string $auto = ''): void {
        global $DB;
        $userid = $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $attemptid = $DB->get_field('quiz_attempts', 'id', ['userid' => $userid, 'state' => 'inprogress'], MUST_EXIST);
        $attempt = \mod_quiz\quiz_attempt::create($attemptid);
        if ($auto === '') {
            $attempt->process_submitted_actions(time(), false, [1 => ['answer' => '']]);
            return;
        }
        $usage = \question_engine::load_questions_usage_by_activity($attempt->get_uniqueid());
        $usage->process_autosave(1, ['answer' => ''], time());
        \question_engine::save_questions_usage_by_activity($usage);
    }

    /**
     * Checks that the browser keeps no copy of an answer.
     *
     * @Then /^the browser should have no copies of biology answers$/
     */
    public function the_browser_has_no_copies(): void {
        // The page deletes them shortly after it has loaded.
        $this->execute_script("const count = () => {
            const request = indexedDB.open('qtype_unibio', 1);
            request.onupgradeneeded = () => request.result.createObjectStore('answers');
            request.onsuccess = () => {
                const found = request.result.transaction('answers').objectStore('answers').count();
                found.onsuccess = () => {
                    window.qtypecopies = found.result
                        + Object.keys(sessionStorage).filter((key) => /^qtype_unibio.*[|]/.test(key)).length;
                    request.result.close();
                    setTimeout(count, 100);
                };
            };
        };
        count();");
        if (!$this->getSession()->wait(self::get_timeout() * 1000, 'window.qtypecopies === 0')) {
            $count = json_encode($this->evaluate_script('window.qtypecopies'));
            throw new ExpectationException('Copies in the browser: ' . $count, $this->getSession());
        }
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

    /**
     * Checks that the search for the code of a watermark is closed for the person who is logged in.
     *
     * The page is asked for in the background, because an error page ends a scenario.
     *
     * @Then /^the search for biology watermarks is refused$/
     */
    public function the_search_for_watermarks_is_refused(): void {
        $url = json_encode((new moodle_url('/question/type/unibio/trace.php'))->out(false));
        $page = (string)$this->evaluate_script("(() => {
            const request = new XMLHttpRequest();
            request.open('GET', {$url}, false);
            request.send();
            return request.responseText;
        })()");
        if (!str_contains($page, 'do not currently have permissions')) {
            throw new ExpectationException('The search for watermarks is open.', $this->getSession());
        }
    }
}
