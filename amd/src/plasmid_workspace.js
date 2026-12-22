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
 * Draws a plasmid as a ring with the labels the student chooses.
 *
 * @module     qtype_unibio/plasmid_workspace
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Stage, draw, following, text} from 'qtype_unibio/stage';

const WIDTH = 760;
const HEIGHT = 440;
const CENTRE = {x: WIDTH / 2, y: HEIGHT / 2};

/** Radius of the ring. */
const RADIUS = 140;

/** Distance of the labels from the centre, and the height of a label. */
const LABEL_X = 176;
const LABEL_HEIGHT = 20;

/** Longest label in the drawing; the full one is in the field and in the name for screen readers. */
const LABEL_LENGTH = 24;

/** Numbers on the ring: at most this many, at steps of 1, 2 or 5 with zeros. */
const TICKS = 8;

/**
 * A point on a circle.
 *
 * @param {number} turn Position from 0 to 1, clockwise from the top.
 * @param {number} radius Radius.
 * @returns {{x: number, y: number}}
 */
const point = (turn, radius) => ({
    x: CENTRE.x + radius * Math.sin(2 * Math.PI * turn),
    y: CENTRE.y - radius * Math.cos(2 * Math.PI * turn),
});

/**
 * The path of an arc.
 *
 * @param {number} from Start from 0 to 1.
 * @param {number} length Length from 0 to 1.
 * @param {number} radius Radius.
 * @returns {string}
 */
const arcPath = (from, length, radius) => {
    // An arc that ends where it starts would not be drawn.
    const visible = Math.min(length, 0.9999);
    const start = point(from, radius);
    const end = point(from + visible, radius);
    return `M ${start.x} ${start.y} A ${radius} ${radius} 0 ${visible > 0.5 ? 1 : 0} 1 ${end.x} ${end.y}`;
};

/**
 * Distance between two numbers on the ring.
 *
 * @param {number} length Length of the plasmid.
 * @returns {number}
 */
const tickStep = (length) => {
    const power = 10 ** Math.floor(Math.log10(length / TICKS));
    return [1, 2, 5, 10].map((factor) => factor * power).find((step) => length / step <= TICKS);
};

/**
 * Give arcs that overlap different distances from the centre.
 *
 * @param {Object[]} arcs Arcs with from and length.
 * @returns {number} Number of lanes.
 */
const assignLanes = (arcs) => {
    const ahead = (a, b) => (b.from - a.from + 1) % 1;
    const overlap = (a, b) => ahead(a, b) < a.length || ahead(b, a) < b.length;
    arcs.forEach((arc, index) => {
        const taken = arcs.slice(0, index).filter((other) => overlap(arc, other)).map((other) => other.lane);
        arc.lane = 0;
        while (taken.includes(arc.lane)) {
            arc.lane++;
        }
    });
    return Math.max(0, ...arcs.map((arc) => arc.lane)) + 1;
};

/**
 * Spread labels on one side so that none covers another.
 *
 * @param {Object[]} shapes Shapes with labelY.
 */
const spreadLabels = (shapes) => {
    shapes.sort((a, b) => a.labelY - b.labelY);
    let limit = LABEL_HEIGHT / 2 + 2;
    shapes.forEach((shape) => {
        shape.labelY = Math.max(shape.labelY, limit);
        limit = shape.labelY + LABEL_HEIGHT + 1;
    });
    limit = HEIGHT - LABEL_HEIGHT / 2 - 2;
    shapes.reverse().forEach((shape) => {
        shape.labelY = Math.min(shape.labelY, limit);
        limit = shape.labelY - LABEL_HEIGHT - 1;
    });
};

/**
 * The map of a question.
 */
class PlasmidMap {
    /**
     * Draw a task.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {Object} view Task from the server.
     */
    constructor(root, view) {
        this.view = view;
        this.fields = view.regions.map((region) => root.querySelector(`[data-qtubio-field="${region.id}"]`));
        this.editable = this.fields.some((field) => field && !field.disabled);
        this.stage = new Stage(root, WIDTH, false);
        this.stage.setHeight(HEIGHT);
        this.shapes = this.measure();
        this.lanes = assignLanes(this.shapes.filter((shape) => !shape.isSite));
        this.spacing = Math.min(16, 64 / this.lanes);
        this.drawRing();
        this.group = this.stage.addGroup(
            this.stage.svg.getAttribute('aria-label'),
            this.editable ? (index, key) => this.handleKey(index, key) : null
        );
        this.drawRegions();
        this.refresh();
        this.group.select(view.regions.findIndex((region) => region.given === null));
        this.connect(root);
    }

    /**
     * Follow the fields and the tiles.
     *
     * @param {HTMLElement} root Wrapper of the task.
     */
    connect(root) {
        this.fields.forEach((field, index) => {
            field?.addEventListener('change', () => this.refresh());
            field?.addEventListener('focus', () => this.group.select(index));
        });
        root.querySelector('[data-qtubio-tiles]')?.addEventListener('click', (event) => {
            const button = event.target.closest('button');
            if (button) {
                this.put(this.group.current, button.dataset.qtubioTile ?? '');
            }
        });
    }

    /**
     * Draw the ring with its numbers and the name in the middle.
     */
    drawRing() {
        const {name, size, length} = this.view;
        const decoration = draw(this.stage.svg, 'g', {'class': 'qtubio-decoration', 'aria-hidden': 'true'});
        draw(decoration, 'circle', {'class': 'qtubio-line', 'cx': CENTRE.x, 'cy': CENTRE.y, 'r': RADIUS});
        const step = tickStep(length);
        const numbers = RADIUS - (this.lanes - 1) * this.spacing - 26;
        for (let position = 0; position < length; position += step) {
            const turn = Math.max(0, position - 1) / length;
            const [outer, inner, label] = [RADIUS + 4, RADIUS - 4, numbers].map((radius) => point(turn, radius));
            draw(decoration, 'line', {'class': 'qtubio-line', 'x1': outer.x, 'y1': outer.y, 'x2': inner.x, 'y2': inner.y});
            draw(decoration, 'text', label, Math.max(1, position));
        }
        draw(decoration, 'text', {x: CENTRE.x, y: CENTRE.y - (name ? 9 : 0)}, name ? name.slice(0, 12) : size);
        if (name) {
            draw(decoration, 'text', {x: CENTRE.x, y: CENTRE.y + 9}, size);
        }
    }

    /**
     * Work out where the regions are.
     *
     * @returns {Object[]} Shapes in the order of the regions.
     */
    measure() {
        const {regions, length} = this.view;
        return regions.map(({start, end, direction}) => {
            const pairs = end === null ? 1 : ((end - start + length) % length) + 1;
            const shape = {from: (start - 1) / length, length: pairs / length, isSite: end === null, direction, lane: 0};
            shape.middle = (shape.from + shape.length / 2) % 1;
            shape.labelY = point(shape.middle, RADIUS + 24).y;
            return shape;
        });
    }

    /**
     * Draw the regions with their labels.
     */
    drawRegions() {
        spreadLabels(this.shapes.filter((shape) => shape.middle < 0.5));
        spreadLabels(this.shapes.filter((shape) => shape.middle >= 0.5));
        this.shapes.forEach((shape, index) => {
            const item = this.group.add(this.editable && this.fields[index] !== null);
            this.drawRegion(item.element, shape, RADIUS - shape.lane * this.spacing, this.spacing - 4);
        });
    }

    /**
     * Draw a region.
     *
     * @param {SVGElement} parent Parent.
     * @param {Object} shape Shape.
     * @param {number} radius Distance from the centre.
     * @param {number} thickness Thickness of the arc.
     */
    drawRegion(parent, shape, radius, thickness) {
        const side = shape.middle < 0.5 ? 1 : -1;
        const from = point(shape.middle, shape.isSite ? RADIUS + 10 : radius);
        const labelX = CENTRE.x + side * LABEL_X;
        const bend = point(shape.middle, RADIUS + 14);
        draw(parent, 'polyline', {
            'class': 'qtubio-leader',
            'points': `${from.x},${from.y} ${bend.x},${bend.y} ${labelX},${shape.labelY}`,
        });
        if (shape.isSite) {
            const inner = point(shape.middle, RADIUS - 10);
            draw(parent, 'line', {'class': 'qtubio-site', 'x1': from.x, 'y1': from.y, 'x2': inner.x, 'y2': inner.y});
        } else {
            // The arrowhead is part of the length, so that its tip marks the end of the region.
            const head = shape.direction === null ? 0 : Math.min(0.02, shape.length / 2);
            const arcFrom = shape.direction === 'counterclockwise' ? shape.from + head : shape.from;
            const arc = arcPath(arcFrom, shape.length - head, radius);
            draw(parent, 'path', {'class': 'qtubio-arc', 'd': arc, 'stroke-width': thickness});
            if (head) {
                this.drawArrow(parent, shape, head, radius, thickness);
            }
        }
        const width = CENTRE.x - LABEL_X - 4;
        draw(parent, 'rect', {
            'class': 'qtubio-shape',
            'x': side > 0 ? labelX : labelX - width,
            'y': shape.labelY - LABEL_HEIGHT / 2,
            'width': width,
            'height': LABEL_HEIGHT,
            'rx': 3,
        });
        draw(parent, 'text', {
            'class': side > 0 ? 'qtubio-start' : 'qtubio-end',
            'x': labelX + side * 6,
            'y': shape.labelY,
        });
    }

    /**
     * Draw the arrowhead of a region.
     *
     * @param {SVGElement} parent Parent.
     * @param {Object} shape Shape.
     * @param {number} head Length of the arrowhead from 0 to 1.
     * @param {number} radius Distance from the centre.
     * @param {number} thickness Thickness of the arc.
     */
    drawArrow(parent, shape, head, radius, thickness) {
        const forward = shape.direction === 'clockwise';
        const tip = forward ? shape.from + shape.length : shape.from;
        const base = forward ? tip - head : tip + head;
        const corners = [
            point(base, radius - thickness),
            point(base, radius + thickness),
            point(tip, radius),
        ];
        draw(parent, 'polygon', {'class': 'qtubio-arrow', 'points': corners.map(({x, y}) => `${x},${y}`).join(' ')});
    }

    /**
     * Label of a region.
     *
     * @param {number} index Index of the region.
     * @returns {string} Empty if there is none yet.
     */
    labelOf(index) {
        return this.view.regions[index].given ?? this.fields[index].value;
    }

    /**
     * What screen readers say about a region.
     *
     * @param {number} index Index of the region.
     * @returns {string}
     */
    describe(index) {
        const {name} = this.view.regions[index];
        const label = this.labelOf(index);
        return label ? text('regionlabelled', {region: name, label}) : text('regionempty', name);
    }

    /**
     * Show the labels of the fields.
     */
    refresh() {
        this.group.items.forEach(({element}, index) => {
            const label = this.labelOf(index);
            const short = label.length > LABEL_LENGTH ? `${label.slice(0, LABEL_LENGTH - 1)}…` : label;
            element.lastChild.textContent = `${index + 1}: ${short || '?'}`;
            element.classList.toggle('qtubio-empty', label === '');
            element.setAttribute('aria-label', this.describe(index));
        });
    }

    /**
     * Label a region.
     *
     * @param {number} index Index of the region.
     * @param {string} label Label, or an empty string to remove it.
     */
    put(index, label) {
        const field = this.fields[index];
        if (!field) {
            this.stage.announce(text('chooseregion'));
            return;
        }
        field.value = label;
        field.dispatchEvent(new Event('change', {bubbles: true}));
        this.stage.announce(this.describe(index));
    }

    /**
     * Handle a key on a region.
     *
     * @param {number} index Index of the region.
     * @param {string} key Key.
     * @returns {boolean} Whether the key was used.
     */
    handleKey(index, key) {
        if (key === 'Backspace' || key === 'Delete') {
            this.put(index, '');
            return true;
        }
        const {labels} = this.view;
        const letter = key.toLowerCase();
        const choices = key === 'Enter' || key === ' '
            ? labels
            : labels.filter((label) => key.length === 1 && label[0].toLowerCase() === letter);
        if (!choices.length) {
            return false;
        }
        this.put(index, following(choices, this.labelOf(index)));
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
    new PlasmidMap(root, view);
};
