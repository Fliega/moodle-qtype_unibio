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
 * The visual editor of a question. It reads and writes the JSON fields of the form, which stay the only place a task is kept.
 *
 * @module     qtype_unibio/editor
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {eventTypes} from 'core_form/events';
import Log from 'core/log';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getStrings} from 'core/str';
import {Canvas} from 'qtype_unibio/editor_canvas';
import {Fields, make} from 'qtype_unibio/editor_fields';
import {text} from 'qtype_unibio/stage';
import {init as startPlayer} from 'qtype_unibio/student_player';

/** Milliseconds without a change before the preview is loaded. */
const DELAY = 700;

/** Strings of the editor. */
const STRINGS = [
    'choice:interaction:activates', 'choice:interaction:inhibits', 'editor:add', 'editor:addtaxon', 'editor:centre',
    'editor:chooseentry', 'editor:corner', 'editor:cornerremoved', 'editor:dissolve', 'editor:group', 'editor:grouperror',
    'editor:imagefrom', 'editor:invalidjson', 'editor:json', 'editor:more', 'editor:movedown', 'editor:moveup', 'editor:newick',
    'editor:newtaxon', 'editor:node', 'editor:previewfailed', 'editor:problems', 'editor:radius', 'editor:ready', 'editor:remove',
    'editor:removetaxa', 'editor:replace', 'editor:replacequestion', 'editor:replacetitle',
    'editor:treeerror', 'editor:unnamed', 'editor:visual', 'taxongroup', 'zoomed',
];

/**
 * Read a JSON object.
 *
 * @param {string} source JSON.
 * @returns {Object|null}
 */
const readObject = (source) => {
    try {
        const data = JSON.parse(source);
        return data !== null && typeof data === 'object' && !Array.isArray(data) ? data : null;
    } catch {
        return null;
    }
};

/**
 * The editor.
 */
class Editor {
    /**
     * Create the editor.
     *
     * @param {HTMLElement} root Its element.
     */
    constructor(root) {
        const find = (selector) => root.querySelector(selector);
        this.root = root;
        this.form = root.closest('form');
        [this.definition, this.rules, this.images] = ['definition', 'rules', 'images']
            .map((name) => this.form.querySelector(`[name="${name}"]`));
        this.schema = JSON.parse(root.dataset.qtubioSchema);
        this.modes = find('[data-qtubio-modes]');
        this.toggle = find('[data-qtubio-toggle]');
        this.message = find('[data-qtubio-message]');
        this.library = find('[data-qtubio-library]');
        this.status = find('[data-qtubio-status]');
        this.preview = find('[data-qtubio-preview]');
        this.showAnswer = find('[data-qtubio-showanswer]');
        this.canvasRoot = find('[data-qtubio-canvas]');
        this.files = [];
        this.request = 0;
        this.touched = !this.library.open;
        this.canvas = new Canvas(this.canvasRoot, () => {
            this.fields.refresh();
            this.save();
        });
        this.fields = new Fields(find('[data-qtubio-fields]').appendChild(make('div')), () => {
            this.save();
            this.drawCanvas();
        }, (key, index) => key === 'entities' && this.usesCanvas() && this.canvas.choose(index));
        this.ruleFields = new Fields(find('[data-qtubio-fields]').appendChild(make('div')), () => this.save());
        this.connect();
        this.setVisual(true);
        root.hidden = false;
    }

    /**
     * Follow the buttons and the form.
     */
    connect() {
        this.toggle.addEventListener('click', () => this.setVisual(!this.visual));
        this.showAnswer.addEventListener('change', () => this.schedule(0));
        this.modes.addEventListener('change', async() => {
            const mode = this.modes.value;
            if (await this.confirm(this.modes)) {
                this.replace({mode});
            } else {
                this.modes.value = this.data.mode;
            }
        });
        this.root.querySelectorAll('[data-qtubio-template]').forEach((button) => {
            button.addEventListener('click', () => this.useTemplate(button));
        });
        // Enter would send the form.
        this.root.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && event.target.matches('input')) {
                event.preventDefault();
            }
        });
        this.form.addEventListener(eventTypes.uploadChanged, () => this.schedule(0));
    }

    /**
     * Show the editor or the JSON fields.
     *
     * @param {boolean} visual Whether to show the editor.
     */
    setVisual(visual) {
        const data = visual ? readObject(this.definition.value) : null;
        const fits = data !== null && Object.hasOwn(this.schema, data.mode);
        this.visual = fits;
        this.message.hidden = !visual || fits;
        this.message.textContent = visual && !fits ? text('editor:invalidjson') : '';
        this.toggle.textContent = text(fits ? 'editor:json' : 'editor:visual');
        this.root.querySelectorAll('[data-qtubio-visual]').forEach((element) => {
            element.hidden = !fits;
        });
        [this.definition, this.rules].forEach((field) => {
            field.closest('.fitem').hidden = fits;
        });
        if (fits) {
            this.show(data);
        } else {
            this.images.closest('.fitem').hidden = false;
        }
    }

    /**
     * Show a definition.
     *
     * @param {Object} data Definition.
     */
    show(data) {
        const mode = this.schema[data.mode];
        this.data = data;
        this.ruleData = readObject(this.rules.value) ?? {};
        // The kind of a step follows from the list in it, which can be cleared in the editor.
        (Array.isArray(data.steps) ? data.steps : []).forEach((step) => {
            if (step && Array.isArray(step.expected_sequence)) {
                step.kind ??= 'polypeptide';
            }
        });
        this.modes.value = data.mode;
        this.images.closest('.fitem').hidden = !mode.images;
        this.fields.show(mode.fields, data);
        this.ruleFields.show(mode.rules, this.ruleData);
        this.drawCanvas();
        this.schedule(0);
    }

    /**
     * Whether the mode has positions to draw.
     *
     * @returns {boolean}
     */
    usesCanvas() {
        return ['anatomy', 'pathway'].includes(this.data.mode);
    }

    /**
     * Draw the positions of the definition.
     */
    drawCanvas() {
        this.canvasRoot.hidden = !this.usesCanvas();
        if (this.usesCanvas()) {
            this.canvas.show(this.data, this.files);
        }
    }

    /**
     * Write the definition into the form.
     */
    save() {
        this.touched = true;
        this.definition.value = JSON.stringify(this.data, null, 4);
        this.rules.value = Object.keys(this.ruleData).length ? JSON.stringify(this.ruleData) : '';
        this.definition.dispatchEvent(new Event('change', {bubbles: true}));
        this.schedule(DELAY);
    }

    /**
     * Ask before a task is replaced that the teacher has worked on.
     *
     * @param {HTMLElement} trigger Element that gets the focus back.
     * @returns {Promise<boolean>}
     */
    confirm(trigger) {
        if (!this.touched) {
            return Promise.resolve(true);
        }
        const texts = ['editor:replacetitle', 'editor:replacequestion', 'editor:replace'].map((key) => text(key));
        return Notification.saveCancelPromise(...texts, {triggerElement: trigger}).then(() => true).catch(() => false);
    }

    /**
     * Replace the definition.
     *
     * @param {Object} data New definition.
     */
    replace(data) {
        this.definition.value = JSON.stringify(data, null, 4);
        // Rules belong to the old task.
        this.rules.value = '';
        this.definition.dispatchEvent(new Event('change', {bubbles: true}));
        this.setVisual(true);
    }

    /**
     * Start from a template.
     *
     * @param {HTMLElement} button Its button.
     */
    async useTemplate(button) {
        if (!await this.confirm(button)) {
            return;
        }
        const pending = new Pending('qtype_unibio/template');
        const {qtubioTemplate: name, qtubioTitle: title} = button.dataset;
        try {
            const args = {contextid: Number(this.root.dataset.qtubioContext), name, draftid: Number(this.images.value)};
            const result = await Ajax.call([{methodname: 'qtype_unibio_use_template', args}])[0];
            this.replace(JSON.parse(result.definition));
            this.touched = false;
            this.library.open = false;
            this.library.querySelector('summary').focus();
            // The file manager loads its list again when its folder is opened.
            this.images.closest('.fitem').querySelector('.fp-path-folder-name')?.click();
            const field = this.form.querySelector('[name="name"]');
            if (field.value.trim() === '') {
                field.value = title;
            }
        } catch (error) {
            Notification.exception(error);
        }
        pending.resolve();
    }

    /**
     * Load the preview after a while. Changes in between start the time again.
     *
     * @param {number} delay Milliseconds.
     */
    schedule(delay) {
        if (!this.visual) {
            return;
        }
        this.pending ??= new Pending('qtype_unibio/preview');
        clearTimeout(this.timer);
        this.request++;
        this.timer = setTimeout(() => this.loadPreview(this.request), delay);
    }

    /**
     * Load the preview.
     *
     * @param {number} request Number of this request; results of older ones are dropped.
     */
    async loadPreview(request) {
        const args = {
            contextid: Number(this.root.dataset.qtubioContext),
            definition: this.definition.value,
            rules: this.rules.value,
            draftid: Number(this.images.value),
            showanswer: this.showAnswer.checked,
        };
        let result = null;
        try {
            result = await Ajax.call([{methodname: 'qtype_unibio_preview_task', args}])[0];
        } catch (error) {
            Log.error(error);
        }
        if (request !== this.request) {
            return;
        }
        if (result) {
            this.showPreview(result);
        } else {
            this.status.replaceChildren(make('div', {'class': 'alert alert-warning'}, text('editor:previewfailed')));
        }
        this.pending.resolve();
        this.pending = null;
    }

    /**
     * Show the result of the server.
     *
     * @param {Object} result Problems, HTML of the task and images.
     */
    showPreview(result) {
        const {problems, html, images} = result;
        if (problems.length) {
            this.status.replaceChildren(make('div', {'class': 'alert alert-warning'}, make('strong', {}, text('editor:problems')),
                make('ul', {'class': 'mb-0'}, ...problems.map((problem) => make('li', {}, problem)))));
        } else {
            this.status.replaceChildren(make('div', {'class': 'alert alert-success'}, text('editor:ready')));
        }
        this.preview.innerHTML = html;
        const task = this.preview.querySelector('.qtubio-task');
        if (task) {
            startPlayer(task.id);
        }
        if (JSON.stringify(images) !== JSON.stringify(this.files)) {
            this.files = images;
            this.fields.files = images;
            this.fields.refresh();
            this.drawCanvas();
        }
    }
}

/**
 * Start the editor.
 *
 * @param {string} id Id of its element.
 */
export const init = async(id) => {
    const pending = new Pending('qtype_unibio/editor');
    try {
        await getStrings(STRINGS.map((key) => ({key, component: 'qtype_unibio'})));
        new Editor(document.getElementById(id));
    } catch (error) {
        Log.error(error);
    }
    pending.resolve();
};
