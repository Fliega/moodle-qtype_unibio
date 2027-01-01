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
 * Reports what a student does in a question, if the question has an interaction log.
 *
 * Actions wait in the tab and are sent in batches: every minute, and when the page is left. A batch that got no reply is
 * sent again, also from the next page with a biology question; the server ignores what it already has. The module
 * core/ajax is not used, because it would lead to the login page when a session has ended, and a log must never take a
 * student away from the quiz.
 *
 * @module     qtype_unibio/interaction_log
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Config from 'core/config';
import Log from 'core/log';
import {names, read, remove, write} from 'qtype_unibio/tab_storage';

/** Web service that takes the batches. */
const METHOD = 'qtype_unibio_log_actions';

/** Time between two reports, in milliseconds. */
const INTERVAL = 60000;

/** Changes of one field within this time are one action, so that typing does not make an entry for every letter. */
const MERGE = 2000;

/** Limits of a batch and of a request. Browsers send 64 KB at most when a page is left. */
const MAX_ACTIONS = 100;
const MAX_BATCHES = 20;
const MAX_KEEPALIVE = 60000;

/** Errors after which it makes sense to send a batch again. */
const TEMPORARY = ['servicerequireslogin', 'requireloginerror', 'invalidsesskey', 'sitemaintenance'];

/** Queues by their name in the tab storage. */
const queues = new Map();

/** Errors that say that the login has ended. */
const LOGGED_OUT = ['servicerequireslogin', 'requireloginerror', 'invalidsesskey'];

/** Longest wait for a reply, in milliseconds. */
const TIMEOUT = 50000;

let sending = false;
let started = false;
let isLoggedOut = false;

/**
 * Store a queue, or delete it when it is empty and its page is gone.
 *
 * @param {string} name Name.
 */
const store = (name) => {
    const queue = queues.get(name);
    if (queue.batches.length || queue.actions.length) {
        write(name, queue);
    } else {
        remove(name);
    }
};

/**
 * Close the open batches. A closed batch never changes, so that the server can recognise it.
 */
const closeBatches = () => {
    queues.forEach((queue, name) => {
        while (queue.actions.length) {
            queue.last++;
            queue.batches.push({batch: queue.last, actions: queue.actions.splice(0, MAX_ACTIONS)});
        }
        store(name);
    });
};

/**
 * Drop the batches the server has taken or will never take.
 *
 * @param {Object[]} sent Batches with name and batch.
 * @param {Object[]} results Results of the server in the same order; it stops after an error.
 */
const settle = (sent, results) => {
    // An error that concerns the whole request comes without a list.
    const codes = [results].flat().map((result) => result?.exception?.errorcode ?? result?.errorcode);
    isLoggedOut = codes.some((code) => LOGGED_OUT.includes(code));
    if (!Array.isArray(results)) {
        return;
    }
    results.forEach((result, index) => {
        if (result.error && TEMPORARY.includes(result.exception?.errorcode)) {
            return;
        }
        const {name, batch} = sent[index];
        const queue = queues.get(name);
        queue.batches = queue.batches.filter((other) => other !== batch);
        store(name);
    });
};

/**
 * Send what is waiting.
 *
 * @param {boolean} leaving Whether the page is being left. The reply is then lost, and the batches stay for the next page.
 * @returns {Promise<void>}
 */
const send = async(leaving) => {
    if (sending && !leaving) {
        return;
    }
    // While somebody logs in again in another tab, a request with the old session would end the new one: Moodle answers it
    // with a cookie of an empty session. So a page that nobody sees waits.
    if (isLoggedOut && (leaving || document.hidden)) {
        return;
    }
    closeBatches();
    const sent = [...queues].flatMap(([name, {batches}]) => batches.map((batch) => ({name, batch}))).slice(0, MAX_BATCHES);
    if (!sent.length) {
        return;
    }
    const body = JSON.stringify(sent.map(({name, batch}, index) => {
        const {usageid, slot, page} = queues.get(name);
        return {index, methodname: METHOD, args: {usageid, slot, page, sent: Date.now(), ...batch}};
    }));
    sending = true;
    const abort = new AbortController();
    const timer = window.setTimeout(() => abort.abort(), TIMEOUT);
    try {
        const response = await fetch(`${Config.wwwroot}/lib/ajax/service.php?sesskey=${Config.sesskey}&info=${METHOD}`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body,
            keepalive: leaving && body.length < MAX_KEEPALIVE,
            signal: abort.signal,
        });
        settle(sent, await response.json());
    } catch (error) {
        // No connection. The batches stay in the queue.
        Log.debug(error);
    }
    window.clearTimeout(timer);
    sending = false;
};

/**
 * Add an action to a queue.
 *
 * @param {string} name Name of the queue.
 * @param {string} kind Kind of the action.
 * @param {string} field Field that changed, or empty.
 * @param {string} value New value of the field, or the whole answer.
 */
const add = (name, kind, field = '', value = '') => {
    const queue = queues.get(name);
    const time = Date.now();
    const previous = queue.actions[queue.actions.length - 1];
    if (kind === 'change' && previous?.kind === kind && previous.field === field && time < queue.mergeUntil) {
        previous.value = value;
        previous.time = time;
    } else {
        queue.actions.push({time, kind, field, value});
        queue.mergeUntil = time + MERGE;
    }
    store(name);
};

/**
 * Take over what earlier pages could not send, and start to report. Also for pages without a log of their own.
 */
export const start = () => {
    if (started) {
        return;
    }
    started = true;
    names().filter((name) => name.startsWith('log/')).forEach((name) => queues.set(name, read(name)));
    window.setInterval(() => send(false), INTERVAL);
    window.addEventListener('pagehide', () => send(true));
    document.addEventListener('visibilitychange', () => {
        if (isLoggedOut && !document.hidden) {
            send(false);
        }
    });
    if (queues.size) {
        send(false);
    }
};

/**
 * The log of a question on this page.
 */
export class InteractionLog {
    /**
     * Start a log.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {HTMLElement} box Data of the attempt.
     */
    constructor(root, box) {
        const {qtubioUsage: usageid, qtubioSlot: slot} = box.dataset;
        const page = [...window.crypto.getRandomValues(new Uint8Array(10))]
            .map((number) => number.toString(16).padStart(2, '0')).join('');
        this.root = root;
        this.values = {};
        this.name = `log/${usageid}-${slot}/${page}`;
        queues.set(this.name, {usageid, slot, page, last: 0, batches: [], actions: [], mergeUntil: 0});
        ['offline', 'online'].forEach((kind) => window.addEventListener(kind, () => add(this.name, kind)));
    }

    /**
     * Report the whole answer.
     *
     * @param {string} kind "open" or "restore".
     * @param {Object} values Values of the fields.
     */
    whole(kind, values) {
        this.values = values;
        add(this.name, kind, '', JSON.stringify({[this.root.dataset.qtubioResponse]: values}));
    }

    /**
     * Report the fields that changed.
     *
     * @param {Object} values Values of all fields.
     */
    changed(values) {
        new Set([...Object.keys(this.values), ...Object.keys(values)]).forEach((field) => {
            if (this.values[field] !== values[field]) {
                add(this.name, 'change', field, values[field] ?? '');
            }
        });
        this.values = values;
    }
}
