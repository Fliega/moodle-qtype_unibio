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
 * Keeps data of biology questions in the session storage of the tab.
 *
 * The browser deletes it with the tab. Data of another user are deleted as soon as a question is opened, because the next student
 * may use the same tab. Storage can be full or switched off; the question then works without it.
 *
 * @module     qtype_unibio/tab_storage
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Log from 'core/log';

const PREFIX = 'qtype_unibio/';

/** Id of the user, set by {@link start}. */
let owner = '';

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
 * Write an entry.
 *
 * @param {string} name Name.
 * @param {*} data Data.
 */
export const write = (name, data) => {
    try {
        window.sessionStorage.setItem(PREFIX + name, JSON.stringify({user: owner, data}));
    } catch (error) {
        Log.debug(error);
    }
};

/**
 * Set the user and delete what belongs to others.
 *
 * @param {string} user Id of the user.
 */
export const start = (user) => {
    owner = user;
    names().filter((name) => read(name) === null).forEach(remove);
};
