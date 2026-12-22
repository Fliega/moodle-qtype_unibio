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
 * Draws the tree a student builds, with the traits on its branches.
 *
 * @module     qtype_unibio/tree_workspace
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Stage, draw, shorten, text} from 'qtype_unibio/stage';

const WIDTH = 800;

/** Where the line of the whole tree starts, and where all taxa end. */
const ROOT_X = 20;
const TIP_X = 560;

/** Longest line between two groups. */
const MAX_STEP = 90;

/** Distance between two taxa, and between the edge and the first one. */
const ROW = 40;
const MARGIN = 34;

/** Size of the sign of a trait. */
const SIGN_WIDTH = 28;
const SIGN_HEIGHT = 18;

/**
 * Numbers of the taxa under a node, sorted.
 *
 * @param {Object} node Node.
 * @returns {number[]}
 */
const taxaOf = (node) => (node.children.length ? node.children.flatMap(taxaOf).sort((a, b) => a - b) : [node.taxon]);

/**
 * What identifies a branch, and how a trait on it is written in its field.
 *
 * @param {Object} node Node the branch leads to.
 * @returns {string}
 */
const keyOf = (node) => taxaOf(node).join(', ');

/**
 * Join nodes into a group.
 *
 * @param {Array} children Nodes; null entries are left out.
 * @param {number[]} traits Traits on the branch of the group.
 * @returns {Object|null} The only node if there is just one, with the traits of both branches; null if there is none.
 */
const join = (children, traits = []) => {
    const nodes = children.filter(Boolean);
    if (nodes.length < 2) {
        return nodes.length ? {...nodes[0], traits: [...nodes[0].traits, ...traits]} : null;
    }
    return {taxon: null, children: nodes.sort((a, b) => taxaOf(a)[0] - taxaOf(b)[0]), traits};
};

/**
 * Read a tree from the field. Like on the server, nothing is an error.
 *
 * @param {string} value Text such as ((1,3),2).
 * @param {number} count Number of taxa.
 * @returns {Object|null} Root, or null if there is no taxon.
 */
const parse = (value, count) => {
    const seen = new Set();
    const open = [[]];
    const close = () => {
        const group = join(open.pop());
        open[open.length - 1].push(group);
    };
    (value.match(/[()]|\d+/g) ?? []).forEach((token) => {
        const number = Number(token);
        if (token === '(') {
            open.push([]);
        } else if (token === ')') {
            if (open.length > 1) {
                close();
            }
        } else if (number >= 1 && number <= count && !seen.has(number)) {
            seen.add(number);
            open[open.length - 1].push({taxon: number, children: [], traits: []});
        }
    });
    while (open.length > 1) {
        close();
    }
    return join(open[0]);
};

/**
 * Write a tree for the field.
 *
 * @param {Object|null} node Node.
 * @returns {string}
 */
const write = (node) => {
    if (!node) {
        return '';
    }
    return node.children.length ? `(${node.children.map(write).join(',')})` : `${node.taxon}`;
};

/**
 * All nodes of a tree, each group before what is in it.
 *
 * @param {Object|null} node Root.
 * @returns {Object[]}
 */
const allNodes = (node) => (node ? [node, ...node.children.flatMap(allNodes)] : []);

/**
 * Move a branch next to another one.
 *
 * @param {Object} node Root of the part to change.
 * @param {Object} moved Node to move.
 * @param {Object} target Node it is joined to; it is not inside the moved one.
 * @returns {Object|null}
 */
const graft = (node, moved, target) => {
    if (node === moved) {
        return null;
    }
    const rest = node.children.length ? join(node.children.map((child) => graft(child, moved, target)), node.traits) : node;
    return node === target ? join([rest, moved]) : rest;
};

/**
 * Remove a taxon, or dissolve a group so that its branches join the next larger one.
 *
 * @param {Object} node Root of the part to change.
 * @param {Object} removed Node to remove.
 * @returns {Object[]} What is left of the node.
 */
const without = (node, removed) => {
    if (node === removed) {
        return node.children;
    }
    return node.children.length ? [join(node.children.flatMap((child) => without(child, removed)), node.traits)] : [node];
};

/**
 * The tree of a question.
 */
class Tree {
    /**
     * Draw a task.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {Object} view Task from the server.
     */
    constructor(root, view) {
        this.view = view;
        this.field = root.querySelector('[data-qtubio-field="newick"]');
        this.traitFields = view.traits.map((name, index) => root.querySelector(`[data-qtubio-field="t${index + 1}"]`));
        this.taxonTiles = [...root.querySelectorAll('[data-qtubio-taxon]')];
        this.traitTiles = [...root.querySelectorAll('[data-qtubio-trait]')];
        this.editable = !this.field.readOnly;
        this.start = null;
        this.trait = null;
        this.stage = new Stage(root, WIDTH, false);
        // Lines between branches come first, so that branches are drawn over them.
        this.lines = draw(this.stage.svg, 'g', {'aria-hidden': 'true'});
        this.group = this.stage.addGroup(text('branchlist'), this.editable ? (index, key) => this.handleKey(index, key) : null);
        this.refresh();
        if (this.editable) {
            this.connect(root);
        }
    }

    /**
     * Follow the fields, the tiles and clicks.
     *
     * @param {HTMLElement} root Wrapper of the task.
     */
    connect(root) {
        [this.field, ...this.traitFields].forEach((field) => field.addEventListener('change', () => this.refresh()));
        this.taxonTiles.forEach((tile, index) => tile.addEventListener('click', () => this.toggleTaxon(index + 1)));
        this.traitTiles.forEach((tile, index) => tile.addEventListener('click', () => this.chooseTrait(index)));
        root.querySelector('[data-qtubio-remove]').addEventListener('click', () => this.remove());
        this.stage.svg.addEventListener('click', (event) => {
            const item = this.stage.find(event.target);
            if (item) {
                this.useBranch(this.group.items.indexOf(item));
            }
        });
    }

    /**
     * Read the fields and draw the tree.
     */
    refresh() {
        const focused = this.group.hasFocus();
        const current = this.nodes?.[this.group.current];
        this.tree = parse(this.field.value, this.view.taxa.length);
        this.nodes = allNodes(this.tree);
        this.placed = new Set();
        this.traitFields.forEach((field, trait) => {
            const numbers = new Set((field.value.match(/\d+/g) ?? []).map(Number));
            const key = [...numbers].sort((a, b) => a - b).join(', ');
            const node = this.nodes.find((candidate) => keyOf(candidate) === key);
            if (node) {
                node.traits.push(trait);
                this.placed.add(trait);
            }
        });
        this.setStart(null);
        this.drawTree();
        this.updateTiles();
        const index = current ? this.nodes.findIndex((node) => keyOf(node) === keyOf(current)) : 0;
        this.group.select(index < 0 ? this.group.current : index, focused);
        if (focused && !this.nodes.length) {
            this.taxonTiles[0].focus();
        }
    }

    /**
     * Show which taxa and traits are on the tree, and which trait is chosen.
     */
    updateTiles() {
        const taxa = this.tree ? taxaOf(this.tree) : [];
        this.taxonTiles.forEach((tile, index) => tile.setAttribute('aria-pressed', taxa.includes(index + 1)));
        this.traitTiles.forEach((tile, index) => {
            tile.setAttribute('aria-pressed', index === this.trait);
            tile.classList.toggle('qtubio-used', this.placed.has(index));
        });
    }

    /**
     * Draw all branches.
     */
    drawTree() {
        this.lines.replaceChildren();
        while (this.group.items.length) {
            this.group.removeLast();
        }
        let row = 0;
        // Taxa are placed from top to bottom, and each group in the middle of its branches.
        const measure = (node) => {
            node.children.forEach(measure);
            if (node.children.length) {
                node.height = 1 + Math.max(...node.children.map((child) => child.height));
                node.y = (node.children[0].y + node.children[node.children.length - 1].y) / 2;
            } else {
                node.height = 0;
                node.y = MARGIN + ROW * row++;
            }
        };
        if (this.tree) {
            measure(this.tree);
        }
        this.stage.setHeight(2 * MARGIN + ROW * Math.max(0, row - 1));
        const step = Math.min(MAX_STEP, (TIP_X - ROOT_X) / ((this.tree?.height ?? 0) + 1));
        const place = (node, from) => {
            node.from = from;
            node.x = TIP_X - node.height * step;
            this.drawBranch(node);
            node.children.forEach((child) => place(child, node.x));
        };
        if (this.tree) {
            place(this.tree, Math.max(ROOT_X, TIP_X - (this.tree.height + 1) * step));
        }
    }

    /**
     * Draw the branch that leads to a node.
     *
     * @param {Object} node Node with its position.
     */
    drawBranch(node) {
        const {from, x, y, children, traits} = node;
        const {element} = this.group.add(this.editable);
        element.setAttribute('aria-label', this.describeWithTraits(node));
        const d = `M ${from} ${y} H ${x}`;
        const right = children.length ? x : WIDTH;
        // A wide invisible line is easier to hit.
        draw(element, 'path', {'class': 'qtubio-hit', 'd': `M ${from} ${y} H ${right}`, 'stroke-width': ROW - 8});
        // The halo starts beside the vertical line, or it would cut into it.
        draw(element, 'path', {'class': 'qtubio-halo', 'd': `M ${from + 2} ${y} H ${x}`, 'stroke-width': 8});
        draw(element, 'path', {'class': 'qtubio-edge', d, 'stroke-width': 3});
        if (children.length) {
            draw(element, 'circle', {'class': 'qtubio-shape', 'cx': x, 'cy': y, 'r': 5});
            const [first, last] = [children[0], children[children.length - 1]];
            draw(this.lines, 'path', {'class': 'qtubio-edge', 'd': `M ${x} ${first.y} V ${last.y}`, 'stroke-width': 3});
        } else {
            draw(element, 'text', {'class': 'qtubio-start', 'x': x + 10, y}, this.name(node.taxon));
        }
        traits.forEach((trait, index) => {
            const middle = from + (x - from) * (index + 1) / (traits.length + 1);
            draw(element, 'rect', {
                'class': 'qtubio-shape',
                'x': middle - SIGN_WIDTH / 2,
                'y': y - SIGN_HEIGHT / 2,
                'width': SIGN_WIDTH,
                'height': SIGN_HEIGHT,
                'rx': 3,
            });
            draw(element, 'text', {x: middle, y}, `T${trait + 1}`);
        });
    }

    /**
     * Name of a taxon in the drawing.
     *
     * @param {number} taxon Number.
     * @returns {string}
     */
    name(taxon) {
        return `${taxon}  ${shorten(this.view.taxa[taxon - 1])}`;
    }

    /**
     * A branch in words.
     *
     * @param {Object} node Node it leads to.
     * @returns {string}
     */
    describe(node) {
        const names = taxaOf(node).map((taxon) => this.view.taxa[taxon - 1]).join(', ');
        if (node === this.tree) {
            return text('wholetree');
        }
        return node.children.length ? text('taxongroup', names) : names;
    }

    /**
     * A branch and what is on it.
     *
     * @param {Object} node Node it leads to.
     * @returns {string}
     */
    describeWithTraits(node) {
        const branch = this.describe(node);
        const traits = node.traits.map((trait) => this.view.traits[trait]).join(', ');
        return traits ? text('branchwithtraits', {branch, traits}) : branch;
    }

    /**
     * Write a new tree into the fields.
     *
     * @param {Object|null} tree Root.
     */
    save(tree) {
        const branches = new Map();
        allNodes(tree).forEach((node) => node.traits.forEach((trait) => branches.set(trait, keyOf(node))));
        this.field.value = write(tree);
        this.traitFields.forEach((field, trait) => {
            // A trait typed for a branch that does not exist yet stays in its field.
            if (branches.has(trait) || this.placed.has(trait)) {
                field.value = branches.get(trait) ?? '';
            }
        });
        // One event is enough: it makes the script read all fields.
        this.field.dispatchEvent(new Event('change', {bubbles: true}));
    }

    /**
     * Select the branch that leads to certain taxa.
     *
     * @param {string} key Key of the branch.
     */
    select(key) {
        const index = this.nodes.findIndex((node) => keyOf(node) === key);
        if (index >= 0) {
            this.group.select(index, this.group.hasFocus());
        }
    }

    /**
     * Put a taxon on the tree, next to everything else, or remove it.
     *
     * @param {number} taxon Number.
     */
    toggleTaxon(taxon) {
        const node = this.nodes.find((candidate) => candidate.taxon === taxon);
        if (node) {
            this.removeBranch(node);
            return;
        }
        const added = {taxon, children: [], traits: []};
        // The tree grows at the root. Traits of the whole tree stay on the whole tree.
        this.save(this.tree?.children.length
            ? join([...this.tree.children, added], this.tree.traits)
            : join([this.tree, added]));
        this.select(`${taxon}`);
        this.stage.announce(text('taxonadded', this.view.taxa[taxon - 1]));
    }

    /**
     * Make a trait the one that the next branch gets, or none if it was chosen already.
     *
     * @param {number} trait Index of the trait.
     */
    chooseTrait(trait) {
        this.setStart(null);
        this.trait = this.trait === trait ? null : trait;
        this.updateTiles();
        this.stage.announce(this.trait === null ? text('joincancelled') : text('traitchosen', this.view.traits[trait]));
    }

    /**
     * Mark the branch that is joined to the next one.
     *
     * @param {Object|null} node Node, or null for none.
     */
    setStart(node) {
        this.start = node;
        this.group.items.forEach(({element}, index) => {
            element.classList.toggle('qtubio-from', node !== null && this.nodes[index] === node);
        });
    }

    /**
     * Put the chosen trait on a branch, or start or finish joining two branches.
     *
     * @param {number} index Index of the branch.
     */
    useBranch(index) {
        const node = this.nodes[index];
        if (this.trait !== null) {
            this.placeTrait(node);
        } else if (this.start === null) {
            this.setStart(node);
            this.stage.announce(text('branchstart', this.describe(node)));
        } else if (this.start === node) {
            this.setStart(null);
            this.stage.announce(text('joincancelled'));
        } else {
            this.joinBranches(this.start, node);
        }
    }

    /**
     * Put the chosen trait on a branch.
     *
     * @param {Object} node Node the branch leads to.
     */
    placeTrait(node) {
        const trait = this.trait;
        const message = text('traitplaced', {trait: this.view.traits[trait], branch: this.describe(node)});
        this.trait = null;
        this.traitFields[trait].value = keyOf(node);
        this.traitFields[trait].dispatchEvent(new Event('change', {bubbles: true}));
        this.stage.announce(message);
    }

    /**
     * Move a branch next to another one, so that both form a group.
     *
     * @param {Object} moved Node to move.
     * @param {Object} target Node it is joined to.
     */
    joinBranches(moved, target) {
        this.setStart(null);
        if (allNodes(moved).includes(target)) {
            this.stage.announce(text('joininside'));
            return;
        }
        const tree = graft(this.tree, moved, target);
        if (write(tree) === write(this.tree)) {
            this.stage.announce(text('treeunchanged'));
            return;
        }
        const inside = taxaOf(moved);
        const taxa = [...taxaOf(target).filter((taxon) => !inside.includes(taxon)), ...inside].sort((a, b) => a - b);
        this.save(tree);
        this.select(taxa.join(', '));
        this.stage.announce(text('branchjoined', taxa.map((taxon) => this.view.taxa[taxon - 1]).join(', ')));
    }

    /**
     * Take the chosen trait off the tree or, without one, remove the selected branch.
     */
    remove() {
        if (this.trait !== null) {
            const field = this.traitFields[this.trait];
            const message = text('pinremoved', this.view.traits[this.trait]);
            this.trait = null;
            field.value = '';
            field.dispatchEvent(new Event('change', {bubbles: true}));
            this.stage.announce(message);
        } else if (this.nodes.length) {
            this.removeBranch(this.nodes[this.group.current]);
        }
    }

    /**
     * Remove a taxon or dissolve a group.
     *
     * @param {Object} node Node.
     */
    removeBranch(node) {
        if (node === this.tree && node.children.length) {
            this.stage.announce(text('wholetreekept'));
            return;
        }
        const message = text('pinremoved', this.describe(node));
        this.save(join(without(this.tree, node)));
        this.stage.announce(message);
    }

    /**
     * Handle a key on a branch.
     *
     * @param {number} index Index of the branch.
     * @param {string} key Key.
     * @returns {boolean} Whether the key was used.
     */
    handleKey(index, key) {
        if (key === 'Enter' || key === ' ') {
            this.useBranch(index);
        } else if (key === 'Backspace' || key === 'Delete') {
            this.remove();
        } else if (key === 'Escape' && (this.start !== null || this.trait !== null)) {
            this.trait = null;
            this.setStart(null);
            this.updateTiles();
            this.stage.announce(text('joincancelled'));
        } else {
            return false;
        }
        return true;
    }
}

/**
 * Draw a task.
 *
 * @param {HTMLElement} root Wrapper of the task.
 * @param {Object} view Task from the server.
 */
export const start = (root, view) => {
    new Tree(root, view);
};
