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
 * Draws the nodes of a pathway and the connections the student makes.
 *
 * @module     qtype_unibio/pathway_workspace
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Stage, draw, frameOf, loadImages, shorten, text, textWidth} from 'qtype_unibio/stage';

/** The drawing is laid out for this width; over images of other widths it is scaled to look the same. */
const WIDTH = 800;

/** Height of a node, and the gap between a node and the end of a connection. */
const NODE_HEIGHT = 28;
const GAP = 4;

/** How far connections bend to one side, so that the two directions between two nodes stay apart. */
const BEND = 14;

/** Signs of the two kinds in the field, and the other kind. */
const SIGNS = {activates: '->', inhibits: '-|'};
const OTHER = {activates: 'inhibits', inhibits: 'activates'};

/** A connection in the field. */
const LINE = /^\s*(\d{1,3})\s*(->|→|-\||⊣)\s*(\d{1,3})\s*$/;

/**
 * The pathway of a question.
 */
class Pathway {
    /**
     * Draw a task.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {Object} view Task from the server.
     * @param {HTMLImageElement|undefined} image Loaded image behind the pathway.
     */
    constructor(root, view, image) {
        this.view = view;
        this.field = root.querySelector('[data-qtubio-field]');
        this.kinds = [...root.querySelectorAll('[data-qtubio-kind]')];
        this.editable = !this.field.readOnly;
        this.kind = 'activates';
        this.from = null;
        const width = image?.naturalWidth ?? view.width;
        const height = image?.naturalHeight ?? view.height;
        this.scale = width / WIDTH;
        this.stage = new Stage(root, width, false);
        this.stage.resize(width, height);
        if (image) {
            draw(this.stage.svg, 'image', {'href': image.src, width, height, 'role': 'img', 'aria-label': image.alt});
        }
        // Connections come first, so that nodes are drawn over them.
        this.edgeGroup = this.stage.addGroup(text('edgelist'), this.editable ? (index, key) => this.edgeKey(index, key) : null);
        this.nodeGroup = this.stage.addGroup(text('nodes'), this.editable ? (index, key) => this.nodeKey(index, key) : null);
        this.boxes = view.nodes.map((node, index) => this.drawNode(node, index));
        this.nodeGroup.select(0);
        this.refresh();
        if (this.editable) {
            this.connect(root);
        }
    }

    /**
     * Follow the field, the buttons and clicks.
     *
     * @param {HTMLElement} root Wrapper of the task.
     */
    connect(root) {
        this.field.addEventListener('change', () => this.refresh());
        this.kinds.forEach((button) => button.addEventListener('click', () => this.setKind(button.dataset.qtubioKind)));
        root.querySelector('[data-qtubio-remove]').addEventListener('click', () => {
            if (this.edges.length) {
                this.remove(this.edgeGroup.current);
            }
        });
        this.stage.svg.addEventListener('click', (event) => {
            const item = this.stage.find(event.target);
            if (item?.group === this.nodeGroup) {
                this.useNode(this.nodeGroup.items.indexOf(item));
            }
        });
    }

    /**
     * Draw a node.
     *
     * @param {Object} node Node from the server.
     * @param {number} index Index of the node.
     * @returns {Object} Centre and half the size of its box.
     */
    drawNode(node, index) {
        const {label, x, y} = node;
        const {element} = this.nodeGroup.add(this.editable);
        const name = `${index + 1}  ${shorten(label)}`;
        const width = textWidth(name);
        element.setAttribute('transform', `translate(${x} ${y}) scale(${this.scale})`);
        element.setAttribute('aria-label', `${index + 1}: ${label}`);
        draw(element, 'rect', {
            'class': 'qtubio-shape',
            'x': -width / 2,
            'y': -NODE_HEIGHT / 2,
            width,
            'height': NODE_HEIGHT,
            'rx': 6,
        });
        draw(element, 'text', {}, name);
        return {x, y, halfWidth: (width / 2 + GAP) * this.scale, halfHeight: (NODE_HEIGHT / 2 + GAP) * this.scale};
    }

    /**
     * Read the connections in the field.
     *
     * @returns {Object[]} Connections with from, to and kind; nodes count from 0.
     */
    read() {
        const edges = new Map();
        this.field.value.split(/[\r\n,;]+/).forEach((line) => {
            const found = LINE.exec(line);
            const [from, to] = found ? [Number(found[1]) - 1, Number(found[3]) - 1] : [];
            if (found && from !== to && this.view.nodes[from] && this.view.nodes[to]) {
                edges.set(`${from}>${to}`, {from, to, kind: ['->', '→'].includes(found[2]) ? 'activates' : 'inhibits'});
            }
        });
        return [...edges.values()].sort((a, b) => a.from - b.from || a.to - b.to);
    }

    /**
     * Draw the connections of the field.
     */
    refresh() {
        const group = this.edgeGroup;
        const focused = group.hasFocus();
        this.edges = this.read();
        while (group.items.length) {
            group.removeLast();
        }
        this.edges.forEach((edge) => {
            const {element} = group.add(this.editable);
            element.setAttribute('aria-label', this.describe(edge));
            this.drawEdge(element, edge);
        });
        group.select(group.current, focused);
        if (focused && !this.edges.length) {
            this.nodeGroup.select(this.nodeGroup.current, true);
        }
    }

    /**
     * Draw a connection.
     *
     * @param {SVGElement} element Element.
     * @param {Object} edge Connection.
     */
    drawEdge(element, edge) {
        const {from, to, kind} = edge;
        const [start, end] = [this.boxes[from], this.boxes[to]];
        const length = Math.hypot(end.x - start.x, end.y - start.y) || 1;
        const bend = 2 * BEND * this.scale / length;
        const middle = {
            x: (start.x + end.x) / 2 - (end.y - start.y) * bend,
            y: (start.y + end.y) / 2 + (end.x - start.x) * bend,
        };
        const [first, last] = [this.border(start, middle), this.border(end, middle)];
        const d = `M ${first.x} ${first.y} Q ${middle.x} ${middle.y} ${last.x} ${last.y}`;
        // A wide invisible line is easier to hit.
        draw(element, 'path', {'class': 'qtubio-hit', d, 'stroke-width': 16 * this.scale});
        draw(element, 'path', {'class': 'qtubio-halo', d, 'stroke-width': 6 * this.scale});
        draw(element, 'path', {'class': 'qtubio-edge', d, 'stroke-width': 2 * this.scale});
        const angle = Math.atan2(last.y - middle.y, last.x - middle.x) * 180 / Math.PI;
        const head = draw(element, 'g', {
            transform: `translate(${last.x} ${last.y}) rotate(${angle}) scale(${this.scale})`,
        });
        if (kind === 'activates') {
            draw(head, 'polygon', {'class': 'qtubio-arrow', 'points': '1,0 -11,-6 -11,6'});
        } else {
            draw(head, 'line', {'class': 'qtubio-edge', 'x1': 0, 'y1': -8, 'x2': 0, 'y2': 8, 'stroke-width': 4});
        }
    }

    /**
     * Where the line from the centre of a box to a point leaves the box.
     *
     * @param {Object} box Box.
     * @param {Object} point Point.
     * @returns {{x: number, y: number}}
     */
    border(box, point) {
        const {x, y, halfWidth, halfHeight} = box;
        const [dx, dy] = [point.x - x, point.y - y];
        const share = Math.min(1, halfWidth / Math.abs(dx || 1e-9), halfHeight / Math.abs(dy || 1e-9));
        return {x: x + dx * share, y: y + dy * share};
    }

    /**
     * A connection in words.
     *
     * @param {Object} edge Connection.
     * @returns {string}
     */
    describe(edge) {
        const {from, to, kind} = edge;
        return text(`edge:${kind}`, {from: this.view.nodes[from].label, to: this.view.nodes[to].label});
    }

    /**
     * Write the connections into the field.
     *
     * @param {Object[]} edges Connections.
     */
    write(edges) {
        this.field.value = edges.map(({from, to, kind}) => `${from + 1} ${SIGNS[kind]} ${to + 1}`).join('\n');
        this.field.dispatchEvent(new Event('change', {bubbles: true}));
    }

    /**
     * Add a connection, or change the kind of one that exists.
     *
     * @param {Object} edge Connection.
     */
    put(edge) {
        const isSame = ({from, to}) => from === edge.from && to === edge.to;
        this.write([...this.edges.filter((other) => !isSame(other)), edge]);
        // The order in the field and in the drawing is the one the server uses.
        this.write(this.edges);
        this.edgeGroup.select(this.edges.findIndex(isSame), this.edgeGroup.hasFocus());
        this.stage.announce(this.describe(edge));
    }

    /**
     * Remove a connection.
     *
     * @param {number} index Index of the connection.
     */
    remove(index) {
        const message = text('edgeremoved', this.describe(this.edges[index]));
        this.write(this.edges.filter((edge, position) => position !== index));
        this.stage.announce(message);
    }

    /**
     * Set the kind of the next connection.
     *
     * @param {string} kind Kind.
     */
    setKind(kind) {
        this.kind = kind;
        this.kinds.forEach((button) => button.setAttribute('aria-pressed', button.dataset.qtubioKind === kind));
        this.stage.announce(text(`edgekind:${kind}`));
    }

    /**
     * Mark the node a connection starts at.
     *
     * @param {number|null} index Index of the node, or null for none.
     */
    setStart(index) {
        this.from = index;
        this.nodeGroup.items.forEach(({element}, position) => element.classList.toggle('qtubio-from', position === index));
    }

    /**
     * Start or finish a connection at a node.
     *
     * @param {number} index Index of the node.
     */
    useNode(index) {
        const from = this.from;
        if (from === null) {
            this.setStart(index);
            this.stage.announce(text('edgestart', this.view.nodes[index].label));
            return;
        }
        this.setStart(null);
        if (from === index) {
            this.stage.announce(text('edgecancelled'));
        } else {
            this.put({from, to: index, kind: this.kind});
        }
    }

    /**
     * Handle a key on a node.
     *
     * @param {number} index Index of the node.
     * @param {string} key Key.
     * @returns {boolean} Whether the key was used.
     */
    nodeKey(index, key) {
        if (key === 'Enter' || key === ' ') {
            this.useNode(index);
        } else if (key.toLowerCase() === 'p') {
            this.setKind(OTHER[this.kind]);
        } else if (key === 'Escape' && this.from !== null) {
            this.setStart(null);
            this.stage.announce(text('edgecancelled'));
        } else {
            return false;
        }
        return true;
    }

    /**
     * Handle a key on a connection.
     *
     * @param {number} index Index of the connection.
     * @param {string} key Key.
     * @returns {boolean} Whether the key was used.
     */
    edgeKey(index, key) {
        if (key === 'Backspace' || key === 'Delete') {
            this.remove(index);
        } else if (key.toLowerCase() === 'p') {
            this.put({...this.edges[index], kind: OTHER[this.edges[index].kind]});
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
 * @returns {Promise<void>}
 */
export const start = async(root, view) => {
    const [image] = await loadImages(root);
    const nodes = image ? view.nodes.map((node) => ({...node, ...frameOf(image).show(node)})) : view.nodes;
    new Pathway(root, {...view, nodes}, image);
};
