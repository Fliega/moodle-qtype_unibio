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
 * Keeps the response of a biology question in step with what the student enters.
 *
 * The response is one hidden field with JSON. The quiz watches it and saves it automatically.
 *
 * @module     qtype_unibio/student_player
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Copy the fields into the response.
 *
 * @param {HTMLElement} root Wrapper of the task.
 */
const updateResponse = (root) => {
    const steps = {};
    root.querySelectorAll('[data-qtubio-step]').forEach((field) => {
        if (field.value.trim() !== '') {
            steps[field.dataset.qtubioStep] = field.value;
        }
    });
    root.querySelector('[data-qtubio-answer]').value = Object.keys(steps).length ? JSON.stringify({steps}) : '';
};

/**
 * Start a question.
 *
 * @param {string} id Id of the wrapper.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (!root) {
        return;
    }
    root.addEventListener('input', () => updateResponse(root));
    // The browser may have restored the fields before this script ran.
    updateResponse(root);
};
