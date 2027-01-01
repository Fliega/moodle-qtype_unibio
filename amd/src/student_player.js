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
 * Keeps the response of a biology question in step with what the student enters, and starts the drawing of the task.
 *
 * The form fields hold the answer. The drawing reads and writes them, so the question also works without it. The response is
 * one hidden field with JSON. The quiz watches it and saves it automatically.
 *
 * @module     qtype_unibio/student_player
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Log from 'core/log';
import Pending from 'core/pending';
import {getStrings} from 'core/str';
import {start as startAnatomy} from 'qtype_unibio/anatomy_workspace';
import {start as startClinical} from 'qtype_unibio/clinical_workspace';
import {start as startGel} from 'qtype_unibio/gel_workspace';
import {start as startKinetics} from 'qtype_unibio/kinetics_workspace';
import {InteractionLog, start as startLogs} from 'qtype_unibio/interaction_log';
import {start as startPathway} from 'qtype_unibio/pathway_workspace';
import {start as startPlasmid} from 'qtype_unibio/plasmid_workspace';
import {Recovery} from 'qtype_unibio/recovery';
import {start as startSequence} from 'qtype_unibio/sequence_workspace';
import {start as startStorage} from 'qtype_unibio/tab_storage';
import {start as startTree} from 'qtype_unibio/tree_workspace';

/** Functions that draw a task, by the name of the mode. */
const WORKSPACES = {
    anatomy: startAnatomy,
    clinical: startClinical,
    gel: startGel,
    kinetics: startKinetics,
    pathway: startPathway,
    plasmid: startPlasmid,
    sequence: startSequence,
    tree: startTree,
};

/** Strings the drawings use. They are loaded once, so that a lost connection does not matter later. */
const STRINGS = [
    'band', 'bandgiven', 'bandremoved', 'bandsfull', 'branchjoined', 'branchlist', 'branchstart', 'branchwithtraits', 'cell',
    'cellempty', 'cellplaced', 'cellremoved', 'chooselabel', 'chooseregion', 'edge:activates', 'edge:inhibits',
    'edgecancelled', 'edgekind:activates', 'edgekind:inhibits', 'edgelist', 'edgeremoved', 'edgestart', 'joincancelled',
    'joininside', 'labelchosen', 'laneempty', 'lanefilled', 'layershown', 'noconnection', 'noconnectiontitle', 'nodes', 'order',
    'orderquestion', 'ordertitle',
    'pinat', 'pinremoved', 'place:above', 'place:below', 'place:between', 'place:level', 'place:none', 'quantityempty',
    'quantityset', 'regionempty', 'regionlabelled', 'taxonadded', 'taxongroup', 'traitchosen', 'traitplaced',
    'treeunchanged', 'wholetree', 'wholetreekept', 'zoomed',
];

/**
 * Copy the fields into the response.
 *
 * @param {HTMLElement} root Wrapper of the task.
 * @returns {Object} Values of the fields that are not empty.
 */
const updateResponse = (root) => {
    const values = {};
    root.querySelectorAll('[data-qtubio-field]').forEach((field) => {
        if (field.value.trim() !== '') {
            values[field.dataset.qtubioField] = field.value;
        }
    });
    root.querySelector('[data-qtubio-answer]').value = Object.keys(values).length
        ? JSON.stringify({[root.dataset.qtubioResponse]: values})
        : '';
    return values;
};

/**
 * Open what the browser has kept, and take over the entries of earlier logs before a new one starts.
 *
 * @param {HTMLElement} box Data of the attempt.
 * @returns {Promise<void>}
 */
const openStorage = async(box) => {
    await startStorage(box.dataset.qtubioUser);
    startLogs();
};

/**
 * Watch the fields.
 *
 * @param {HTMLElement} root Wrapper of the task.
 * @param {HTMLElement|null} box Data of the attempt, or null if it is not stored on the server.
 * @returns {Promise<void>} Done when an unsent answer is back.
 */
const watchFields = async(root, box) => {
    let recovery = null;
    let log = null;
    const update = () => {
        const current = updateResponse(root);
        recovery?.keep();
        log?.changed(current);
    };
    root.addEventListener('input', update);
    root.addEventListener('change', update);
    // The browser may have restored the fields before this script ran.
    updateResponse(root);
    if (!box) {
        return;
    }
    const input = root.querySelector('[data-qtubio-answer]');
    const before = input.value;
    await openStorage(box);
    recovery = new Recovery(root, box);
    log = 'qtubioLog' in box.dataset ? new InteractionLog(root, box) : null;
    log?.whole('open', updateResponse(root));
    // This happens before the drawing starts, so the drawing shows the restored answer.
    if (recovery.restore(input.value !== before)) {
        log?.whole('restore', updateResponse(root));
        recovery.keep(recovery.time);
        recovery.announce();
    }
};

/**
 * Draw the task.
 *
 * @param {HTMLElement} root Wrapper of the task.
 * @returns {Promise<void>}
 */
const openWorkspace = async(root) => {
    await getStrings(STRINGS.map((key) => ({key, component: 'qtype_unibio'})));
    await WORKSPACES[root.dataset.qtubioMode](root, JSON.parse(root.dataset.qtubioView));
    root.querySelectorAll('[data-qtubio-workspace]').forEach((element) => {
        element.hidden = false;
    });
    root.querySelectorAll('[data-qtubio-fallback]').forEach((element) => {
        element.hidden = true;
    });
};

/**
 * Take care of the answer.
 *
 * @param {HTMLElement} root Wrapper of the task.
 * @param {HTMLElement|null} box Data of the attempt, or null if it is not stored on the server.
 * @returns {Promise<void>}
 */
const startAttempt = async(root, box) => {
    if (root.querySelector('[data-qtubio-answer]')) {
        await watchFields(root, box);
    } else if (box) {
        await openStorage(box);
        new Recovery(root, box).forget();
    }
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
    const box = document.getElementById(`${id}-attempt`);
    const pending = new Pending('qtype_unibio/workspace');
    startAttempt(root, box)
        .then(() => openWorkspace(root))
        .catch((error) => Log.error(error))
        .finally(() => pending.resolve());
};
