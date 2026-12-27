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
 * Orders tests in a clinical case and shows their results.
 *
 * The server records each order before it sends the result. The field "ordered" only tells the question that something changed,
 * so that the quiz saves the page and an answer after a new test counts as a new one.
 *
 * @module     qtype_unibio/clinical_workspace
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import Pending from 'core/pending';
import {callService} from 'qtype_unibio/request';
import {text} from 'qtype_unibio/stage';

/**
 * Ask before an order that can cost marks.
 *
 * @param {HTMLElement} button Button of the test.
 * @returns {Promise<boolean>}
 */
const isConfirmed = (button) => {
    const cost = button.dataset.qtubioCost;
    if (!cost) {
        return Promise.resolve(true);
    }
    return Notification.saveCancelPromise(text('ordertitle'), text('orderquestion', cost), text('order'))
        .then(() => true)
        .catch(() => false);
};

/**
 * Show the result of a test in place of its button.
 *
 * @param {HTMLElement} item Entry of the test.
 * @param {Object} result Result from the server.
 */
const showResult = (item, result) => {
    const box = item.querySelector('[data-qtubio-result]');
    const paragraph = document.createElement('p');
    paragraph.className = 'qtubio-text mb-1';
    paragraph.textContent = result.text;
    box.replaceChildren(paragraph);
    if (result.imageurl) {
        const image = document.createElement('img');
        image.className = 'img-fluid';
        image.alt = result.imagealt;
        image.src = result.imageurl;
        box.append(image);
    }
    box.hidden = false;
    item.querySelector('[data-qtubio-order]').remove();
    // The button had the focus. Screen readers read the result when it gets the focus.
    box.focus();
};

/**
 * Order a test.
 *
 * @param {HTMLElement} root Wrapper of the task.
 * @param {HTMLElement} button Button of the test.
 */
const order = async(root, button) => {
    // Without this, a double click would ask twice.
    button.disabled = true;
    if (!await isConfirmed(button)) {
        button.disabled = false;
        button.focus();
        return;
    }
    const pending = new Pending('qtype_unibio/order');
    const item = button.closest('[data-qtubio-test]');
    const test = item.dataset.qtubioTest;
    try {
        const result = await callService('qtype_unibio_order_result', {
            usageid: root.dataset.qtubioUsage,
            slot: root.dataset.qtubioSlot,
            test,
        });
        showResult(item, result);
        const field = root.querySelector('[data-qtubio-field="ordered"]');
        field.value = `${field.value} ${test}`.trim();
        field.dispatchEvent(new Event('change', {bubbles: true}));
    } catch (error) {
        button.disabled = false;
        Notification.exception(error);
    }
    pending.resolve();
};

/**
 * Start a clinical case.
 *
 * @param {HTMLElement} root Wrapper of the task.
 */
export const start = (root) => {
    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-qtubio-order]');
        if (button) {
            order(root, button);
        }
    });
};
