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
 * Pages with biology questions for the tests.
 *
 * The contents of tasks.json are what the modes send for the questions of the test helper (tests/helper.php). The templates are
 * the real ones.
 *
 * @module     qtype_unibio/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {readFileSync} from 'node:fs';
import {load, page, seen, send, server, settle, stub, template, text, texts} from './kit/moodle.mjs';

export const TASKS = JSON.parse(readFileSync(new URL('tasks.json', import.meta.url), 'utf8'));

/** The storage of a browser tab. Its keys are its own properties, as in a browser. */
class Storage {
    getItem(key) {
        return Object.hasOwn(this, key) ? this[key] : null;
    }
    setItem(key, value) {
        this[key] = String(value);
    }
    removeItem(key) {
        delete this[key];
    }
}

/** A database with one table, as far as the module "database" uses it. */
class Database {
    table = new Map();
    open() {
        const answer = (run) => {
            const request = {};
            queueMicrotask(() => {
                request.result = run();
                request.onsuccess?.();
            });
            return request;
        };
        const {table} = this;
        const store = {
            put: (value, key) => answer(() => void table.set(key, structuredClone(value))),
            get: (key) => answer(() => structuredClone(table.get(key))),
            delete: (key) => answer(() => void table.delete(key)),
            getAllKeys: () => answer(() => [...table.keys()]),
        };
        return answer(() => ({transaction: () => ({objectStore: () => store})}));
    }
}

/**
 * A browser. Pass the same one to several pages, and they share what the browser has kept.
 *
 * @returns {Object}
 */
export const browser = () => ({tab: new Storage(), database: new Database()});

const clone = (value) => structuredClone(value);

/**
 * HTML of a question.
 *
 * @param {string} id Id of its wrapper
 * @param {string} task Name in tasks.json
 * @param {Object} more Values of the template that differ; "attempt" has those of the data of the attempt
 * @returns {string}
 */
const question = (id, task, {attempt, change, ...more} = {}) => {
    const data = clone(TASKS[task]);
    change?.(data);
    const {mode} = data.view;
    const context = {
        mode, readonly: false, inputname: `${id}_answer`, answer: '', error: '', usageid: 7, slot: 1, images: [], ...data, ...more,
    };
    if (mode === 'anatomy') {
        data.view.solution ??= [];
        context.images = data.view.layers.map(({number, alt}) => ({url: `https://moodle.test/${number}.png`, alt, frame: ''}));
    }
    context.view = JSON.stringify(data.view);
    const box = attempt ? template('attempt', {userid: 3, usageid: 7, slot: 1, saved: '', received: '[]', log: false, ...attempt}) : '';
    return (template(mode, context) + box).replaceAll('uniq1', id);
};

/** Dialogue of saveCancel() as in Moodle: nobody is told when it is closed in another way. */
const saveCancel = async(title, body, save, onsave, oncancel, {triggerElement} = {}) => {
    const {default: Modal} = globalThis.stubsOfMoodle('core/modal_save_cancel');
    const modal = await Modal.create({title, body, buttons: {save}, show: true});
    modal.root.addEventListener('modal:save', onsave);
    modal.root.addEventListener('modal:cancel', oncancel);
    modal.root.addEventListener('modal:hidden', () => triggerElement?.focus());
    return modal;
};

/** Prepares a page for the modules. */
export const open = (html, {tab, database} = browser()) => {
    page(html);
    server.answers({
        'qtype_unibio_log_actions': {},
        'qtype_unibio_preview_task': {problems: [], html: '', images: []},
    });
    // What was typed can always be read here. A browser says otherwise for "1e" in a field for numbers.
    Object.defineProperty(HTMLElement.prototype, 'validity', {configurable: true, get: () => ({badInput: false, valid: true})});
    const loaded = new Set();
    stub('core/str', {getStrings: async(list) => list.map(({key, component}) => {
        loaded.add(`${component}/${key}`);
        if (!(key in texts)) {
            throw new Error(`The language file has no text "${key}"`);
        }
        return texts[key];
    })});
    M.util.get_string = (key, component, a) => {
        if (!loaded.has(`${component}/${key}`)) {
            throw new Error(`The text "${key}" was not loaded before`);
        }
        return text(key, component, a);
    };
    // The modules write an error to the console and go on. Here it must not get lost.
    seen.errors = [];
    stub('core/log', {...globalThis.stubsOfMoodle('core/log'), error: (error) => seen.errors.push(error)});
    const usual = globalThis.stubsOfMoodle('core/notification');
    stub('core/notification', {...usual, saveCancel});
    Object.defineProperty(window, 'crypto', {configurable: true, value: globalThis.crypto});
    // The page was loaded from the server at this moment.
    const opened = Date.now();
    Object.defineProperty(window, 'performance', {configurable: true, value: {
        timeOrigin: opened, getEntriesByType: () => [{transferSize: 1000, requestStart: 0}],
    }});
    // The timers of a page must not keep the tests waiting after the last one.
    for (const name of ['setTimeout', 'setInterval']) {
        window[name] = (...all) => {
            const timer = globalThis[name](...all);
            timer.unref?.();
            return timer;
        };
    }
    window.indexedDB = database;
    window.sessionStorage = globalThis.sessionStorage = tab;
    // The drawing has the size of its view box, so a position on the screen is one in the drawing.
    globalThis.DOMPoint = class {
        constructor(x, y) {
            Object.assign(this, {x, y});
        }
        matrixTransform() {
            return this;
        }
    };
    document.querySelectorAll('svg').forEach((svg) => {
        svg.getScreenCTM = () => ({inverse: () => null});
    });
    document.querySelectorAll('img').forEach((image) => {
        Object.assign(image, {decode: async() => undefined, naturalWidth: 800, naturalHeight: 600});
    });
};

const control = (id) => {
    const root = document.getElementById(id);
    const all = (selector) => [...root.querySelectorAll(selector)];
    const svg = root.querySelector('[data-qtubio-svg]');
    return {
        root, svg, all,
        field: (name) => root.querySelector(`[data-qtubio-field="${name}"]`),
        answer() {
            const {value} = root.querySelector('[data-qtubio-answer]');
            return value === '' ? null : JSON.parse(value)[root.dataset.qtubioResponse];
        },
        button: (label) => all('button').find((one) => one.textContent.trim() === label),
        item: (start) => all('.qtubio-item').find((one) => one.getAttribute('aria-label')?.startsWith(start)),
        items: () => all('.qtubio-item').map((one) => one.getAttribute('aria-label')),
        says: () => root.querySelector('[data-qtubio-live]').textContent,
        click: (target, x, y) => send(target, 'click', {clientX: x, clientY: y, detail: 1}),
        box: document.getElementById(`${id}-attempt`),
    };
};

/**
 * Opens a page with questions.
 *
 * @param {Object} questions Arguments of question() by id
 * @param {Object} [from] Browser
 * @returns {Promise<Object[]>}
 */
export const attempts = async(questions, from = browser()) => {
    const html = Object.entries(questions).map(([id, [task, more]]) => question(id, task, more)).join('');
    open(`<form id="responseform">${html}</form>`, from);
    const {init} = await load('student_player');
    Object.keys(questions).forEach((id) => init(id));
    await settle();
    if (seen.errors.length) {
        throw seen.errors[0];
    }
    return Object.keys(questions).map(control);
};

/** Opens a page with one question. */
export const attempt = async(task, more = {}, from = browser()) => (await attempts({q1: [task, more]}, from))[0];

/** The last dialogue that asks something. */
export const dialogue = () => seen.modals.at(-1);

/**
 * Hides or shows the tab.
 *
 * @param {boolean} isHidden
 */
export const hide = (isHidden) => {
    Object.defineProperty(document, 'hidden', {configurable: true, value: isHidden});
    send(document, 'visibilitychange');
};

/**
 * Opens the editor of the form.
 *
 * @param {Object} definition Definition in the form
 * @param {Object} schema Fields by mode, as the server sends them
 * @returns {Promise<Object>}
 */
export const editor = async(definition, schema) => {
    const modes = Object.keys(schema).map((name) => ({name, title: name}));
    const html = template('editor', {
        contextid: 1, schema: JSON.stringify(schema), modes, new: false,
        templates: [{name: 'dig', title: 'Digest A & B', image: 'https://moodle.test/dig.png', modename: 'Gel'}],
    }).replaceAll('uniq1', 'editor');
    const field = (name, value) => `<div class="fitem"><textarea name="${name}">${value}</textarea></div>`;
    open(`<form>${field('name', '')}${field('rules', '')}${field('images', '12')}${html}</form>`);
    const area = document.createElement('div');
    area.className = 'fitem';
    area.innerHTML = '<textarea name="definition"></textarea>';
    area.firstChild.value = JSON.stringify(definition);
    document.querySelector('form').append(area);
    await (await load('editor')).init('editor');
    await settle();
    if (seen.errors.length) {
        throw seen.errors[0];
    }
    const root = document.getElementById('editor');
    return {
        root,
        field: (name) => root.querySelector(`[data-qtubio-key="${name}"]`).querySelector('input, textarea, select'),
        saved: () => JSON.parse(area.firstChild.value),
        status: () => root.querySelector('[data-qtubio-status]').textContent,
        name: () => document.querySelector('[name="name"]').value,
    };
};
