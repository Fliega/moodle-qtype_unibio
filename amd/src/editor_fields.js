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
 * The form of the visual editor. It is built from the list of fields that the server sends for each mode.
 *
 * @module     qtype_unibio/editor_fields
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {text} from 'qtype_unibio/stage';
import {TreeField, taxaOf} from 'qtype_unibio/editor_tree';

/** Entries that can serve as the title of a card. */
const TITLES = ['label', 'trait', 'lane_id', 'filename', 'assay_id', 'step_id', 'id'];

/** Number of the next id. */
let nextId = 1;

/**
 * Make an element.
 *
 * @param {string} name Name of the element.
 * @param {Object} attributes Attributes.
 * @param {...(Node|string)} children Content.
 * @returns {HTMLElement}
 */
export const make = (name, attributes = {}, ...children) => {
    const element = document.createElement(name);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
    element.append(...children);
    return element;
};

/**
 * Whether a value is an object with entries.
 *
 * @param {*} value Value.
 * @returns {boolean}
 */
const isObject = (value) => value !== null && typeof value === 'object' && !Array.isArray(value);

/**
 * A list in a definition; anything else counts as empty.
 *
 * @param {*} value Value.
 * @returns {Array}
 */
export const listOf = (value) => (Array.isArray(value) ? value : []);

/**
 * Read numbers from a text. What is no number stays as it is, so that the server can complain about it.
 *
 * @param {string} value Text.
 * @returns {Array}
 */
const readNumbers = (value) => value.split(/[\s,;]+/).filter(Boolean)
    .map((part) => (Number.isFinite(Number(part)) ? Number(part) : part));

/**
 * Read numbers that can have decimals. In "0,5 1 2,5" the commas are decimal commas, in "1, 2, 5" and "1,2,5" they separate.
 *
 * @param {string} value Text.
 * @returns {Array}
 */
const readDecimals = (value) => {
    const isSeparatedOtherwise = /[\s;]/.test(value.trim()) && !/,(?!\d)/.test(value) && !/,\d+,/.test(value);
    return readNumbers(isSeparatedOtherwise ? value.replace(/(\d),(\d)/g, '$1.$2') : value);
};

/**
 * The form for one definition.
 */
export class Fields {
    /**
     * Create a form.
     *
     * @param {HTMLElement} root Where to put it.
     * @param {Function} onChange Called after each change.
     * @param {Function} onOpen Called with the key of a list and the index of the entry that was opened.
     */
    constructor(root, onChange, onOpen = () => undefined) {
        this.root = root;
        this.onChange = onChange;
        this.onOpen = onOpen;
        this.files = [];
        this.opened = new WeakSet();
    }

    /**
     * Show a definition.
     *
     * @param {Object[]} fields Fields of its mode.
     * @param {Object} data Definition. It is changed in place, and entries without a field are kept.
     */
    show(fields, data) {
        this.data = data;
        this.parents = new WeakMap();
        this.refreshers = [];
        this.root.replaceChildren(...this.build(fields, data));
        this.refresh();
    }

    /**
     * Bring everything up to date that depends on other entries or was changed in the drawing.
     */
    refresh() {
        this.refreshers = this.refreshers.filter(({element}) => element.isConnected);
        this.refreshers.forEach(({run}) => run());
    }

    /**
     * Keep an element up to date.
     *
     * @param {HTMLElement} element Element.
     * @param {Function} run Function.
     */
    follow(element, run) {
        this.refreshers.push({element, run});
    }

    /**
     * Change an entry.
     *
     * @param {Object} data Object with the entry.
     * @param {string} key Entry.
     * @param {*} value New value; undefined removes the entry.
     */
    write(data, key, value) {
        if (value === undefined) {
            delete data[key];
        } else {
            data[key] = value;
        }
        const parent = this.parents.get(data);
        if (parent) {
            parent.data[parent.key] = data;
        }
        this.refresh();
        this.onChange();
    }

    /**
     * Build the fields of an object.
     *
     * @param {Object[]} fields Fields.
     * @param {Object} data Object.
     * @returns {HTMLElement[]}
     */
    build(fields, data) {
        const [basic, advanced] = [false, true].map((hidden) => fields.filter((field) => Boolean(field.advanced) === hidden)
            .map((field) => this.buildField(field, data)));
        if (advanced.length) {
            basic.push(make('details', {'class': 'mb-2'}, make('summary', {'class': 'small'}, text('editor:more')), ...advanced));
        }
        return basic;
    }

    /**
     * Build a field with its label.
     *
     * @param {Object} field Field.
     * @param {Object} data Object with the entry.
     * @returns {HTMLElement}
     */
    buildField(field, data) {
        const id = `qtubio-field-${nextId++}`;
        const element = {
            list: () => this.buildList(field, data),
            group: () => this.buildGroup(field, data),
            checkbox: () => this.buildCheckbox(field, data, id),
            refs: () => this.buildChoices(field, data, () => this.choices(field.source)),
            taxa: () => this.buildChoices(field, data, () => taxaOf(this.data).map((name) => [name, name])),
        }[field.type]?.() ?? this.buildInput(field, data, id);
        element.dataset.qtubioKey = field.key;
        if (field.when) {
            const [key, value] = field.when;
            this.follow(element, () => {
                element.hidden = (data[key] ?? false) !== value;
            });
        }
        return element;
    }

    /**
     * The label of a field, with the name of the entry, because messages refer to it.
     *
     * @param {Object} field Field.
     * @returns {Array}
     */
    caption(field) {
        return [field.label, ' ', make('span', {'class': 'qtubio-key', 'aria-hidden': 'true', 'dir': 'ltr'}, field.key)];
    }

    /**
     * Build a field that is filled in as text or chosen from a list.
     *
     * @param {Object} field Field.
     * @param {Object} data Object with the entry.
     * @param {string} id Id.
     * @returns {HTMLElement}
     */
    buildInput(field, data, id) {
        const element = make('div', {'class': 'mb-2'}, make('label', {'for': id, 'class': 'mb-0'}, ...this.caption(field)));
        if (field.type === 'tree') {
            const tree = new TreeField(data, (value) => this.writeInput(field, data, value), make, id);
            element.append(tree.element);
            this.follow(tree.element, () => tree.refresh());
        }
        const {input, read, value} = this.control(field, data);
        input.id = id;
        if (field.help) {
            input.setAttribute('aria-describedby', `${id}-help`);
            element.append(make('div', {'class': 'small', 'id': `${id}-help`}, field.help));
        }
        element.append(input);
        input.addEventListener(input.tagName === 'SELECT' ? 'change' : 'input', () => {
            // A number that is half written has no value yet.
            if (!input.validity.badInput) {
                this.writeInput(field, data, input.value.trim() === '' ? undefined : read(input.value));
            }
        });
        this.follow(input, () => {
            if (input.tagName === 'SELECT') {
                const choices = field.type === 'select' ? field.choices : [['', '–'], ...this.choices(field.source)];
                this.fillSelect(input, choices, value());
            } else if (input !== document.activeElement) {
                input.value = value();
            }
        });
        return element;
    }

    /**
     * Change the entry of a field and remove the one it replaces.
     *
     * @param {Object} field Field.
     * @param {Object} data Object with the entry.
     * @param {*} value New value.
     */
    writeInput(field, data, value) {
        if (field.replaces) {
            delete data[field.replaces];
        }
        this.write(data, field.key, value);
    }

    /**
     * The input of a field, and how its text and its value are made from each other.
     *
     * @param {Object} field Field.
     * @param {Object} data Object with the entry.
     * @returns {{input: HTMLElement, read: Function, value: Function}}
     */
    control(field, data) {
        const plain = () => String(data[field.key] ?? '');
        const line = (type = 'text') => make('input', {type, 'class': 'form-control', 'autocomplete': 'off'});
        const area = (rows) => make('textarea', {rows, 'class': 'form-control', 'spellcheck': 'false'});
        const select = () => make('select', {'class': 'form-select qtubio-select'});
        const number = () => {
            const input = line('number');
            input.step = 'any';
            return {input, read: Number, value: plain};
        };
        const controls = {
            number,
            integer: number,
            textarea: () => ({input: area(3), read: String, value: plain}),
            names: () => ({
                input: area(3),
                read: (value) => value.split('\n').map((name) => name.trim()).filter(Boolean),
                value: () => listOf(data[field.key]).join('\n'),
            }),
            numbers: () => ({input: line(), read: field.key === 'concentrations' ? readDecimals : readNumbers,
                value: () => listOf(data[field.key]).join(' ')}),
            corners: () => ({
                input: line(),
                read: (value) => value.trim().split(/\s+/).map(readNumbers),
                value: () => listOf(data[field.key]).map((corner) => listOf(corner).join(',')).join(' '),
            }),
            sequence: () => ({
                input: line(),
                read: (value) => (data.kind === 'polypeptide' ? value.split(/[\s-]+/).filter(Boolean) : value),
                value: () => (Array.isArray(data[field.key]) ? data[field.key].join('-') : plain()),
            }),
            select: () => ({input: select(), read: String, value: plain}),
            ref: () => ({input: select(), read: String, value: plain}),
            file: () => ({input: select(), read: String, value: plain}),
        };
        const control = controls[field.type]?.() ?? {input: line(), read: String, value: plain};
        if (field.type === 'tree') {
            control.input.placeholder = text('editor:newick');
            control.input.dir = 'ltr';
        }
        return control;
    }

    /**
     * Values to choose from.
     *
     * @param {string[]|undefined} source List of the definition, entry with the value and entry with the name. Without a source,
     *     the uploaded files.
     * @returns {string[][]} Values and names.
     */
    choices(source) {
        if (!source) {
            return this.files.map(({name}) => [name, name]);
        }
        const [list, key, label] = source;
        return listOf(this.data[list])
            .map((entry) => (key ? [entry?.[key], entry?.[label] ?? entry?.[key]] : [entry, entry]))
            .filter(([value]) => value !== undefined && value !== '')
            .map((entry) => entry.map(String));
    }

    /**
     * Fill a list of options.
     *
     * @param {HTMLSelectElement} select List.
     * @param {string[][]} choices Values and names.
     * @param {string} value Current value. It stays in the list even if it can no longer be chosen.
     */
    fillSelect(select, choices, value) {
        const all = choices.some(([choice]) => choice === value) ? choices : [...choices, [value, value || '–']];
        const state = JSON.stringify(all);
        if (state !== select.dataset.state) {
            select.replaceChildren(...all.map(([choice, name]) => make('option', {value: choice}, name)));
            select.dataset.state = state;
        }
        select.value = value;
    }

    /**
     * Build a field for yes or no.
     *
     * @param {Object} field Field.
     * @param {Object} data Object with the entry.
     * @param {string} id Id.
     * @returns {HTMLElement}
     */
    buildCheckbox(field, data, id) {
        const input = make('input', {type: 'checkbox', 'class': 'form-check-input', id});
        const standard = field.default ?? false;
        input.addEventListener('change', () => {
            this.write(data, field.key, input.checked === standard ? undefined : input.checked);
        });
        this.follow(input, () => {
            input.checked = data[field.key] ?? standard;
        });
        return make('div', {'class': 'form-check mb-2'}, input,
            make('label', {'for': id, 'class': 'form-check-label'}, ...this.caption(field)));
    }

    /**
     * Build a field in which several values can be chosen.
     *
     * @param {Object} field Field.
     * @param {Object} data Object with the entry.
     * @param {Function} choices Returns values and names.
     * @returns {HTMLElement}
     */
    buildChoices(field, data, choices) {
        const box = make('div', {'class': 'qtubio-tiles'});
        const isChosen = (value) => listOf(data[field.key]).some((entry) => this.sameName(entry, value));
        this.follow(box, () => {
            const state = JSON.stringify(choices());
            if (state !== box.dataset.state) {
                box.dataset.state = state;
                box.replaceChildren(...choices().map(([value, name]) => {
                    const input = make('input', {type: 'checkbox', 'class': 'qtubio-check'});
                    input.value = value;
                    input.addEventListener('change', () => {
                        const chosen = [...box.querySelectorAll('input:checked')].map((other) => other.value);
                        this.write(data, field.key, chosen.length ? chosen : undefined);
                    });
                    return make('label', {'class': 'mb-0 me-2 mr-2'}, input, name);
                }));
            }
            box.querySelectorAll('input').forEach((input) => {
                input.checked = isChosen(input.value);
            });
        });
        return make('fieldset', {'class': 'mb-2'}, make('legend', {'class': 'h6 mb-1'}, ...this.caption(field)),
            ...(field.help ? [make('div', {'class': 'small'}, field.help)] : []), box);
    }

    /**
     * Whether two names are the same. Underscores in names of taxa stand for spaces.
     *
     * @param {*} one Name.
     * @param {string} other Name.
     * @returns {boolean}
     */
    sameName(one, other) {
        return String(one).replaceAll('_', ' ') === other.replaceAll('_', ' ');
    }

    /**
     * Build fields that belong together.
     *
     * @param {Object} field Field.
     * @param {Object} data Object with the entry.
     * @returns {HTMLElement}
     */
    buildGroup(field, data) {
        const child = isObject(data[field.key]) ? data[field.key] : {};
        this.parents.set(child, {data, key: field.key});
        return make('fieldset', {'class': 'qtubio-card qtubio-section'},
            make('legend', {'class': 'h6 mb-1'}, ...this.caption(field)), ...this.build(field.fields, child));
    }

    /**
     * Build a list of entries.
     *
     * @param {Object} field Field.
     * @param {Object} data Object with the list.
     * @returns {HTMLElement}
     */
    buildList(field, data) {
        const cards = make('div');
        const add = make('button', {'type': 'button', 'class': 'btn btn-secondary btn-sm'}, text('editor:add', field.label));
        const items = () => listOf(data[field.key]).filter(isObject);
        const redraw = (focus) => {
            cards.replaceChildren(...items().map((item, index) => this.buildCard(field, item, index, change)));
            add.disabled = items().length >= field.max;
            this.refresh();
            const target = cards.children[Math.min(focus, items().length - 1)];
            (target?.querySelector('summary') ?? add).focus();
        };
        const change = (list, focus) => {
            data[field.key] = list;
            redraw(focus);
            this.onChange();
        };
        add.addEventListener('click', () => {
            const item = this.newEntry(field, items());
            this.opened.add(item);
            change([...items(), item], items().length);
            this.onOpen(field.key, items().length - 1);
        });
        cards.append(...items().map((item, index) => this.buildCard(field, item, index, change)));
        add.disabled = items().length >= field.max;
        return make('div', {'class': 'qtubio-section', 'role': 'group', 'aria-label': field.label},
            make('div', {'class': 'h6 mb-1'}, ...this.caption(field)), cards, add);
    }

    /**
     * A new entry of a list, with ids that no other entry has.
     *
     * @param {Object} field List.
     * @param {Object[]} items Entries it already has.
     * @returns {Object}
     */
    newEntry(field, items) {
        const entry = {};
        field.fields.forEach(({key, auto, type, choices}) => {
            if (auto) {
                const used = items.map((item) => item[key]);
                const free = [...Array(items.length + 1).keys()].map((index) => `${auto}${index + 1}`);
                entry[key] = free.find((id) => !used.includes(id));
            } else if (type === 'select') {
                Object.assign(entry, choices[0][0] === '' ? {} : {[key]: choices[0][0]});
            }
        });
        return entry;
    }

    /**
     * Build the card of an entry.
     *
     * @param {Object} field List.
     * @param {Object} item Entry.
     * @param {number} index Index.
     * @param {Function} change Called with the new list and the index of the card that gets the focus.
     * @returns {HTMLElement}
     */
    buildCard(field, item, index, change) {
        const title = make('summary');
        const card = make('details', {'class': 'qtubio-card mb-2'}, title);
        const fill = () => {
            // Long lists would be slow if all of their fields were built at once.
            if (card.children.length === 1) {
                card.append(...this.build(field.fields, item), this.cardButtons(field, item, change));
            }
        };
        if (this.opened.has(item)) {
            fill();
            card.open = true;
        }
        title.addEventListener('click', () => {
            if (!card.open) {
                fill();
                this.refresh();
                this.opened.add(item);
                this.onOpen(field.key, listOf(this.data[field.key]).indexOf(item));
            } else {
                this.opened.delete(item);
            }
        });
        this.follow(title, () => {
            const name = item.from !== undefined
                ? [item.from, item.interaction ? text(`choice:interaction:${item.interaction}`) : '–', item.to ?? '–'].join(' ')
                : TITLES.map((key) => item[key]).find((value) => typeof value === 'string' && value.trim() !== '');
            title.textContent = `${index + 1}. ${name ?? text('editor:unnamed')}`;
        });
        return card;
    }

    /**
     * Buttons to move and remove an entry.
     *
     * @param {Object} field List.
     * @param {Object} item Entry.
     * @param {Function} change See buildCard().
     * @returns {HTMLElement}
     */
    cardButtons(field, item, change) {
        const parent = this.data;
        const button = (key, action) => {
            const element = make('button', {'type': 'button', 'class': 'btn btn-secondary btn-sm'}, text(key));
            element.addEventListener('click', () => {
                const list = listOf(parent[field.key]).filter(isObject);
                action(list, list.indexOf(item));
            });
            return element;
        };
        const move = (step) => (list, index) => {
            const target = Math.max(0, Math.min(index + step, list.length - 1));
            list.splice(target, 0, ...list.splice(index, 1));
            change(list, target);
        };
        return make('div', {'class': 'qtubio-tiles'},
            button('editor:moveup', move(-1)),
            button('editor:movedown', move(1)),
            button('editor:remove', (list, index) => change(list.filter((other) => other !== item), index)));
    }
}
