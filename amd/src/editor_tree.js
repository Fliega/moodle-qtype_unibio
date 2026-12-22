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
 * The field for a tree: taxa that are joined into groups, and the same tree in Newick format.
 *
 * @module     qtype_unibio/editor_tree
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {text} from 'qtype_unibio/stage';

/** A sign, a name in quotes, a name without quotes, or a length or comment. The server reads trees in the same way. */
const TOKEN = /\s*(?:([(),])|'((?:[^']|'')+)'|([^()[\]':;,]+)|(:[^()[\]':;,]*|\[[^\]]*\]))\s*/y;

/**
 * Read a tree. A taxon is {name}, and a group is {children}.
 *
 * @param {string} newick Text in Newick format.
 * @returns {Object|null} Null if it is not one tree.
 */
export const readTree = (newick) => {
    const source = newick.replace(/\s*;\s*$/, '');
    const open = [{children: []}];
    let last = '(';
    TOKEN.lastIndex = 0;
    while (TOKEN.lastIndex < source.length) {
        const found = TOKEN.exec(source);
        if (!found) {
            return null;
        }
        const [, sign, quoted, plain, other] = found;
        const starts = last === '(' || last === ',';
        if (other?.startsWith('[')) {
            continue;
        }
        if (sign === '(') {
            if (!starts) {
                return null;
            }
            open.push({children: []});
        } else if (starts) {
            const name = quoted?.replaceAll("''", "'") ?? plain;
            if (name === undefined) {
                return null;
            }
            open.at(-1).children.push({name: name.trim()});
        } else if (sign === ')') {
            if (open.length === 1) {
                return null;
            }
            const group = open.pop();
            open.at(-1).children.push(group);
        } else if (sign === undefined && last !== ')' && other === undefined) {
            return null;
        }
        last = sign ?? 'name';
    }
    return open.length === 1 && open[0].children.length === 1 ? open[0].children[0] : null;
};

/**
 * Write a tree in Newick format.
 *
 * @param {Object} node Tree.
 * @returns {string} Without the semicolon at the end.
 */
const writeTree = (node) => {
    if (node.children) {
        return `(${node.children.map(writeTree).join(',')})`;
    }
    return /[()[\]:;,']/.test(node.name) ? `'${node.name.replaceAll("'", "''")}'` : node.name;
};

/**
 * Read nested lists such as {"children": [{"label": "Pan"}]}.
 *
 * @param {Object} data Nested lists.
 * @returns {Object}
 */
const readNested = (data) => (Array.isArray(data?.children) && data.children.length
    ? {children: data.children.map(readNested)}
    : {name: String(data?.label ?? '')});

/**
 * The tree of a definition.
 *
 * @param {Object} data Definition.
 * @returns {Object|null}
 */
const treeOf = (data) => {
    if (typeof data.newick_source === 'string') {
        return data.newick_source.trim() ? readTree(data.newick_source) : {children: []};
    }
    return data.expected_tree ? readNested(data.expected_tree) : {children: []};
};

/**
 * Names of all taxa behind a branch.
 *
 * @param {Object} node Branch.
 * @returns {string[]}
 */
const namesOf = (node) => (node.children ? node.children.flatMap(namesOf) : [node.name]);

/**
 * Names of the taxa on the tree of a definition, as students see them.
 *
 * @param {Object} data Definition.
 * @returns {string[]}
 */
export const taxaOf = (data) => namesOf(treeOf(data) ?? {children: []}).map((name) => name.replaceAll('_', ' '));

/**
 * The part of the field that shows and changes the groups.
 */
export class TreeField {
    /**
     * Create the field.
     *
     * @param {Object} data Definition.
     * @param {Function} write Called with the new tree in Newick format.
     * @param {Function} make Makes an element from a name, attributes and children.
     * @param {string} id Prefix for ids.
     */
    constructor(data, write, make, id) {
        this.data = data;
        this.write = write;
        this.make = make;
        this.selected = new Set();
        this.list = make('div');
        this.message = make('div', {'class': 'small', 'role': 'status'});
        this.input = make('input', {'type': 'text', 'class': 'form-control', 'id': `${id}-taxon`, 'autocomplete': 'off'});
        this.input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                this.addTaxon();
            }
        });
        const button = (key, action) => {
            const element = make('button', {'type': 'button', 'class': 'btn btn-secondary btn-sm'}, text(key));
            element.addEventListener('click', action);
            return element;
        };
        this.element = make('div', {'class': 'qtubio-card mb-2'},
            this.list,
            make('div', {'class': 'qtubio-tiles mb-2'},
                button('editor:group', () => this.join()),
                button('editor:dissolve', () => this.dissolve()),
                button('editor:removetaxa', () => this.remove())),
            this.message,
            make('label', {'for': `${id}-taxon`}, text('editor:newtaxon')),
            make('div', {'class': 'd-flex'}, this.input, button('editor:addtaxon', () => this.addTaxon())));
        this.refresh();
    }

    /**
     * Show the tree of the definition.
     */
    refresh() {
        const tree = treeOf(this.data);
        const state = tree && writeTree(tree);
        if (state === this.state && this.list.childNodes.length) {
            return;
        }
        this.state = state;
        this.tree = tree;
        this.selected.clear();
        this.boxes = [];
        this.message.textContent = tree ? '' : text('editor:treeerror');
        this.list.replaceChildren(tree ? this.show(tree.children ?? [tree]) : '');
    }

    /**
     * Show the branches of a group.
     *
     * @param {Object[]} nodes Branches.
     * @returns {HTMLElement}
     */
    show(nodes) {
        return this.make('ul', {'class': 'qtubio-branches mb-2'}, ...nodes.map((node) => {
            const names = namesOf(node).join(', ');
            const name = node.children ? text('taxongroup', names) : names;
            const box = this.make('input', {'type': 'checkbox', 'class': 'qtubio-check'});
            box.addEventListener('change', () => this.selected[box.checked ? 'add' : 'delete'](node));
            this.boxes.push(box);
            const label = this.make('label', {'class': 'mb-0'}, box, name);
            return this.make('li', {}, label, node.children ? this.show(node.children) : '');
        }));
    }

    /**
     * Find the group a branch belongs to.
     *
     * @param {Object} node Branch.
     * @param {Object} group Where to look.
     * @returns {Object|undefined}
     */
    parentOf(node, group = this.tree) {
        if (group.children?.includes(node)) {
            return group;
        }
        return group.children?.map((child) => this.parentOf(node, child)).find(Boolean);
    }

    /**
     * Save the changed tree.
     */
    save() {
        this.write(this.tree.children?.length === 0 ? undefined : `${writeTree(this.tree)};`);
        this.refresh();
        // The boxes were drawn again, so the focus would be lost.
        if (!this.element.contains(document.activeElement)) {
            this.boxes[0]?.focus();
        }
    }

    /**
     * Make a group of the selected branches.
     */
    join() {
        const nodes = [...this.selected];
        const parent = nodes.length > 1 && this.parentOf(nodes[0]);
        if (!parent || !nodes.every((node) => parent.children.includes(node)) || nodes.length === parent.children.length) {
            this.message.textContent = text('editor:grouperror');
            return;
        }
        const place = Math.min(...nodes.map((node) => parent.children.indexOf(node)));
        const group = {children: parent.children.filter((node) => nodes.includes(node))};
        parent.children = parent.children.filter((node) => !nodes.includes(node));
        parent.children.splice(place, 0, group);
        this.save();
    }

    /**
     * Put the branches of the selected groups into the group around them.
     */
    dissolve() {
        this.selected.forEach((node) => {
            const parent = node.children && this.parentOf(node);
            parent?.children.splice(parent.children.indexOf(node), 1, ...node.children);
        });
        this.save();
    }

    /**
     * Remove the selected branches, and groups that have only one branch left.
     */
    remove() {
        const prune = (node) => {
            if (!node.children) {
                return node;
            }
            const children = node.children.filter((child) => !this.selected.has(child)).map(prune).filter(Boolean);
            return children.length > 1 ? {children} : children[0];
        };
        const tree = prune(this.tree);
        this.tree = tree?.children ? tree : {children: tree ? [tree] : []};
        this.save();
    }

    /**
     * Add the taxon in the text field to the whole tree.
     */
    addTaxon() {
        const name = this.input.value.trim();
        if (!name || !this.tree) {
            return;
        }
        this.tree.children ??= [];
        this.tree.children.push({name});
        this.input.value = '';
        this.save();
    }
}
