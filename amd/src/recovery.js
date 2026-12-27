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
 * Restores answers that did not reach the server, for example after a lost connection.
 *
 * Each change is kept in the tab, together with all states of the answer this tab has seen. When the question is opened
 * again and the server has one of the earlier states, the kept answer is newer and is put back. If the server has a state
 * this tab never saw, the answer was changed elsewhere, and the server is right. No clocks are compared.
 *
 * @module     qtype_unibio/recovery
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {isUnsent, onAutosave} from 'qtype_unibio/received';
import {read, remove, write} from 'qtype_unibio/tab_storage';

/** Most states to remember. After more changes without the server, an answer is no longer restored. */
const MAX_STATES = 5000;

/** When to tell the quiz about a restored answer, in milliseconds. It ignores changes made before its automatic saving starts. */
const REMINDERS = [0, 2000, 10000];

/**
 * A short fingerprint of a text.
 *
 * @param {string} text Text.
 * @returns {string}
 */
const fingerprint = (text) => {
    let first = 7;
    let second = 11;
    for (let index = 0; index < text.length; index++) {
        const code = text.charCodeAt(index);
        first = (first * 33 + code) % 4294967291;
        second = (second * 65599 + code) % 4294967279;
    }
    return first.toString(36) + '.' + second.toString(36);
};

/**
 * The kept answer of a question.
 */
export class Recovery {
    /**
     * Start with the state of the server.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {HTMLElement} box Data of the attempt.
     */
    constructor(root, box) {
        this.root = root;
        this.box = box;
        this.name = `answer/${box.dataset.qtubioUsage}-${box.dataset.qtubioSlot}`;
        this.input = root.querySelector('[data-qtubio-answer]');
        this.states = [];
        this.last = null;
        /** Time of the last change that is kept. */
        this.time = null;
        onAutosave((start) => this.time && this.time <= start && remove(this.name, start));
    }

    /**
     * Forget the kept answer.
     */
    forget() {
        remove(this.name);
    }

    /**
     * Put the kept answer into the fields if the server has neither got it nor something newer.
     *
     * @param {boolean} isTouched Whether the student has changed something on this page already. That is newer.
     * @returns {boolean} Whether a field changed.
     */
    restore(isTouched) {
        const saved = this.box.dataset.qtubioSaved;
        const kept = read(this.name);
        this.states = [fingerprint(saved), fingerprint(this.input.value)];
        if (isTouched) {
            this.keep();
            return false;
        }
        this.last = this.input.value;
        const isNewer = kept && kept.answer !== saved && kept.states.includes(fingerprint(saved))
            && isUnsent(kept.answer, kept.time, JSON.parse(this.box.dataset.qtubioReceived));
        if (!isNewer || !this.fill(kept.answer)) {
            this.forget();
            return false;
        }
        this.states = [...kept.states, ...this.states];
        this.time = kept.time;
        return true;
    }

    /**
     * Fill the fields.
     *
     * @param {string} answer Response as the hidden field had it.
     * @returns {boolean} Whether a field changed.
     */
    fill(answer) {
        const values = (answer ? JSON.parse(answer)[this.root.dataset.qtubioResponse] : null) ?? {};
        let changed = false;
        this.root.querySelectorAll('[data-qtubio-field]:not([data-qtubio-server])').forEach((field) => {
            const before = field.value;
            field.value = values[field.dataset.qtubioField] ?? '';
            changed = changed || field.value !== before;
        });
        return changed;
    }

    /**
     * Tell the student and the quiz that the answer was restored.
     */
    announce() {
        const message = this.box.querySelector('[data-qtubio-restored]');
        message.className = 'alert alert-info mt-2 mb-2';
        message.textContent = message.dataset.qtubioRestored;
        REMINDERS.forEach((delay) => window.setTimeout(
            () => this.input.dispatchEvent(new Event('change', {bubbles: true})),
            delay
        ));
    }

    /**
     * Keep the current answer.
     *
     * @param {number|null} time When it was changed, null for now.
     */
    keep(time = null) {
        const answer = this.input.value;
        if (answer === this.last) {
            return;
        }
        this.last = answer;
        this.time = time ?? Date.now();
        this.states = [...this.states, fingerprint(answer)].slice(-MAX_STATES);
        write(this.name, {answer, states: this.states, time: this.time});
    }
}
