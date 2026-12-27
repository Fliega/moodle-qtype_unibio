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
 * Keeps data of biology questions in the session storage of the tab, and answers also in the database of the browser.
 *
 * Data of another user are deleted as soon as a question is opened, because the next student may use the same
 * computer. Storage can be full or switched off; the question then works without it.
 *
 * @module     qtype_unibio/tab_storage
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Log from 'core/log';
import {drop, load, put} from 'qtype_unibio/database';

const PREFIX = 'qtype_unibio/';

/** Entries with this start have a second copy, which outlives a new login. The log does without: two tabs must not send it. */
const COPIED = 'answer/';

/** Id of the user, set by {@link start}. */
let owner = '';

/** @type {Promise<void>|null} Done when the answers of the database are back in the tab. */
let ready = null;

/**
 * Names of all entries.
 *
 * @returns {string[]} Without the prefix.
 */
export const names = () => {
    try {
        return Object.keys(window.sessionStorage).filter((key) => key.startsWith(PREFIX)).map((key) => key.slice(PREFIX.length));
    } catch (error) {
        Log.debug(error);
        return [];
    }
};

/**
 * Delete an entry.
 *
 * @param {string} name Name.
 */
export const remove = (name) => {
    try {
        window.sessionStorage.removeItem(PREFIX + name);
    } catch (error) {
        Log.debug(error);
    }
    if (name.startsWith(COPIED)) {
        drop(PREFIX + name);
    }
};

/**
 * Read an entry.
 *
 * @param {string} name Name.
 * @returns {*} Null if there is none for this user.
 */
export const read = (name) => {
    try {
        const entry = JSON.parse(window.sessionStorage.getItem(PREFIX + name));
        return entry && entry.user === owner ? entry.data : null;
    } catch (error) {
        Log.debug(error);
        return null;
    }
};

/**
 * Write an entry into the storage of the tab.
 *
 * @param {string} name Name.
 * @param {*} data Data.
 */
const writeToTab = (name, data) => {
    try {
        window.sessionStorage.setItem(PREFIX + name, JSON.stringify({user: owner, data}));
    } catch (error) {
        Log.debug(error);
    }
};

/**
 * Write an entry.
 *
 * @param {string} name Name.
 * @param {*} data Data.
 */
export const write = (name, data) => {
    writeToTab(name, data);
    if (name.startsWith(COPIED)) {
        put(PREFIX + name, owner, data);
    }
};

/**
 * Set the user, delete what belongs to others, and put back the answers that a new login has removed from the tab.
 *
 * @param {string} user Id of the user.
 * @returns {Promise<void>}
 */
export const start = (user) => {
    if (!ready || owner !== user) {
        owner = user;
        names().filter((name) => read(name) === null).forEach(remove);
        // Only once: an answer that is removed later must not come back.
        ready = load(user).then((copies) => copies.map(([key, data]) => [key.slice(PREFIX.length), data])
            .filter(([name]) => read(name) === null)
            .forEach(([name, data]) => writeToTab(name, data)));
    }
    return ready;
};
