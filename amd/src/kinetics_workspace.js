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
 * Draws points of a measurement with the curves and readings of the student.
 *
 * @module     qtype_unibio/kinetics_workspace
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Stage, draw, niceStep, shorten, text} from 'qtype_unibio/stage';

const WIDTH = 760;

/** The area between the axes. */
const PLOT = {x: 70, y: 40, width: 670, height: 330};

/** Boxes below the diagram, one for each number to find. */
const BOX_TOP = 432;
const BOX_ROW = 32;
const BOX_COLUMNS = 2;
const BOX = {width: 364, height: 26};

/** Numbers on an axis: at most this many. */
const TICKS = 8;

/** Width of a name above the diagram. */
const LEGEND_WIDTH = 220;

/** How far an arrow key moves a number, and how far with Shift. */
const STEP = 5;
const SMALL_STEP = 1;

/** Digits of a number set in the diagram. */
const DIGITS = 4;

/**
 * Remove what is left over from calculating with binary numbers.
 *
 * @param {number} value Number.
 * @returns {number}
 */
const tidy = (value) => Number(value.toPrecision(10));

/**
 * An axis that starts at 0.
 *
 * @param {number} max Largest number.
 * @param {number} length Length in the drawing.
 * @returns {Object} Functions between numbers and positions, and the numbers to show.
 */
const linearAxis = (max, length) => {
    const step = niceStep(max, TICKS);
    return {
        position: (value) => (value / max) * length,
        value: (position) => (position / length) * max,
        ticks: Array.from({length: Math.floor(tidy(max / step)) + 1}, (unused, index) => tidy(index * step)),
    };
};

/**
 * A logarithmic axis.
 *
 * @param {number} min Smallest number, above 0.
 * @param {number} max Largest number.
 * @param {number} length Length in the drawing.
 * @returns {Object} Like linearAxis().
 */
const logarithmicAxis = (min, max, length) => {
    const range = Math.log(max / min);
    const powers = [];
    for (let power = Math.floor(Math.log10(min)); power <= Math.log10(max); power++) {
        powers.push(power);
    }
    const ticks = (factors) => powers.flatMap((power) => factors.map((factor) => tidy(factor * 10 ** power)))
        .filter((tick) => tick >= min && tick <= max);
    const candidates = [ticks([1, 2, 5]), ticks([1]), [min, max]];
    return {
        position: (value) => (Math.log(value / min) / range) * length,
        value: (position) => min * Math.exp((position / length) * range),
        ticks: candidates.find((list) => list.length >= 2 && list.length <= TICKS + 2) ?? [min, max],
    };
};

/**
 * The diagram of a question.
 */
class Diagram {
    /**
     * Draw a task.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {Object} view Task from the server.
     */
    constructor(root, view) {
        this.view = view;
        this.fields = view.quantities.map(({id}) => root.querySelector(`[data-qtubio-field="${id}"]`));
        this.editable = this.fields.some((field) => !field.readOnly);
        this.axes = this.measure();
        this.stage = new Stage(root, WIDTH, false);
        this.stage.setHeight(BOX_TOP + Math.ceil(view.quantities.length / BOX_COLUMNS) * BOX_ROW);
        this.drawAxes();
        // An inner drawing cuts off what is outside the axes.
        this.plot = draw(this.stage.svg, 'svg', {...PLOT, 'aria-hidden': 'true'});
        this.drawPoints();
        this.area = draw(this.stage.svg, 'rect', {...PLOT, 'class': 'qtubio-click', 'data-qtubio-picture': 1});
        this.group = this.stage.addGroup(
            this.stage.svg.getAttribute('aria-label'),
            this.editable ? (index, key, shift) => this.handleKey(index, key, shift) : null,
            true
        );
        this.boxes = view.quantities.map((quantity, index) => this.drawBox(index));
        this.group.select(0);
        this.refresh();
        this.connect();
    }

    /**
     * Follow the fields, the selection and clicks in the diagram.
     */
    connect() {
        this.fields.forEach((field, index) => {
            field.addEventListener('change', () => this.refresh());
            field.addEventListener('focus', () => {
                this.group.select(index);
                this.refresh();
            });
        });
        this.stage.svg.addEventListener('focusin', () => this.refresh());
        if (this.editable) {
            this.area.addEventListener('click', (event) => {
                const point = this.stage.pointOf(event);
                const index = this.group.current;
                this.set(index, this.view.quantities[index].axis === 'x' ? point.x - PLOT.x : PLOT.y + PLOT.height - point.y);
                this.group.select(index, true);
            });
        }
    }

    /**
     * Work out the axes from what students may see.
     *
     * @returns {{x: Object, y: Object}}
     */
    measure() {
        const {series, quantities, logarithmic} = this.view;
        const points = series.flatMap((entry) => entry.points);
        const xs = points.map(([x]) => x);
        const top = Math.max(...points.map(([, y]) => y), ...quantities.map(({level}) => level ?? 0));
        // The highest rate is above half of Vmax, so Vmax always fits.
        const space = top * (logarithmic ? 1.1 : 2);
        const step = niceStep(space, TICKS);
        return {
            x: logarithmic
                ? logarithmicAxis(Math.min(...xs), Math.max(...xs), PLOT.width)
                : linearAxis(Math.max(...xs), PLOT.width),
            y: linearAxis(tidy(Math.ceil(tidy(space / step)) * step), PLOT.height),
        };
    }

    /**
     * Draw the axes with their numbers and names.
     */
    drawAxes() {
        const axes = draw(this.stage.svg, 'g', {'class': 'qtubio-decoration', 'aria-hidden': 'true'});
        const bottom = PLOT.y + PLOT.height;
        draw(axes, 'path', {
            'class': 'qtubio-line',
            'd': `M ${PLOT.x} ${PLOT.y} V ${bottom} H ${PLOT.x + PLOT.width}`,
        });
        this.axes.x.ticks.forEach((tick) => {
            const x = PLOT.x + this.axes.x.position(tick);
            draw(axes, 'line', {'class': 'qtubio-line', 'x1': x, 'x2': x, 'y1': bottom, 'y2': bottom + 5});
            draw(axes, 'text', {x, y: bottom + 16}, tick);
        });
        this.axes.y.ticks.forEach((tick) => {
            const y = bottom - this.axes.y.position(tick);
            draw(axes, 'line', {'class': 'qtubio-line', 'x1': PLOT.x - 5, 'x2': PLOT.x, 'y1': y, 'y2': y});
            draw(axes, 'text', {'class': 'qtubio-end', 'x': PLOT.x - 8, y}, tick);
        });
        draw(axes, 'text', {x: PLOT.x + PLOT.width / 2, y: bottom + 38}, this.view.xlabel);
        draw(axes, 'text', {transform: `translate(14 ${PLOT.y + PLOT.height / 2}) rotate(-90)`}, this.view.ylabel);
    }

    /**
     * Draw the measured points, with a sign for each series, and the names of the series.
     */
    drawPoints() {
        const layer = draw(this.stage.svg, 'g', {'class': 'qtubio-decoration', 'aria-hidden': 'true'});
        this.view.series.forEach(({label, points}, index) => {
            const x = PLOT.x + index * LEGEND_WIDTH + 8;
            this.drawSign(layer, index, x, 16);
            draw(layer, 'text', {'class': 'qtubio-start', 'x': x + 12, 'y': 16}, shorten(label));
            points.forEach((point) => {
                const {x: left, y: top} = this.locate(point);
                this.drawSign(layer, index, PLOT.x + left, PLOT.y + top);
            });
        });
    }

    /**
     * Draw the sign of a series: a disc, an empty square or a triangle.
     *
     * @param {SVGElement} parent Parent.
     * @param {number} series Index of the series.
     * @param {number} x Horizontal position.
     * @param {number} y Vertical position.
     */
    drawSign(parent, series, x, y) {
        if (series === 0) {
            draw(parent, 'circle', {'class': 'qtubio-centre', 'cx': x, 'cy': y, 'r': 5});
        } else if (series === 1) {
            draw(parent, 'rect', {'class': 'qtubio-point', 'x': x - 5, 'y': y - 5, 'width': 10, 'height': 10});
        } else {
            draw(parent, 'polygon', {'class': 'qtubio-centre', 'points': `${x},${y - 7} ${x + 6},${y + 5} ${x - 6},${y + 5}`});
        }
    }

    /**
     * Position of a point between the axes.
     *
     * @param {number[]} point Numbers on both axes.
     * @returns {{x: number, y: number}}
     */
    locate([x, y]) {
        return {x: this.axes.x.position(x), y: PLOT.height - this.axes.y.position(y)};
    }

    /**
     * Draw the box of a number.
     *
     * @param {number} index Index of the number.
     * @returns {{element: SVGElement, label: SVGElement}}
     */
    drawBox(index) {
        const {element} = this.group.add(this.editable);
        const x = 8 + (index % BOX_COLUMNS) * (BOX.width + 12);
        const y = BOX_TOP + Math.floor(index / BOX_COLUMNS) * BOX_ROW;
        draw(element, 'rect', {'class': 'qtubio-shape', x, y, ...BOX, 'rx': 3});
        return {element, label: draw(element, 'text', {x: x + BOX.width / 2, y: y + BOX.height / 2})};
    }

    /**
     * The number in a field.
     *
     * @param {number} index Index of the number.
     * @returns {number|null} Null if there is no number above 0.
     */
    valueOf(index) {
        const value = Number(this.fields[index].value);
        return value > 0 ? value : null;
    }

    /**
     * Draw what the fields contain.
     */
    refresh() {
        this.boxes.forEach(({element, label}, index) => {
            const {title, detail} = this.view.quantities[index];
            const value = this.valueOf(index);
            label.textContent = `${shorten(title)} (${detail}): ${value ?? '?'}`;
            element.classList.toggle('qtubio-empty', value === null);
            element.setAttribute('aria-label', this.describe(index));
        });
        this.plot.replaceChildren();
        if (this.view.curve) {
            this.drawCurve(this.view.curve, 'qtubio-line');
        }
        this.view.series.forEach((series, index) => this.drawFit(index));
        this.drawGuides(this.group.current);
    }

    /**
     * Draw a curve.
     *
     * @param {number[][]} points Points on the curve.
     * @param {string} name CSS class.
     */
    drawCurve(points, name) {
        const places = points.map((point) => this.locate(point)).map(({x, y}) => `${x},${y}`);
        draw(this.plot, 'polyline', {'class': name, 'points': places.join(' ')});
    }

    /**
     * Draw the curve for the Vmax and Km of the student.
     *
     * @param {number} series Index of the series.
     */
    drawFit(series) {
        const read = (axis) => {
            const index = this.view.quantities.findIndex((quantity) => quantity.series === series && quantity.axis === axis);
            return index < 0 ? null : this.valueOf(index);
        };
        const [vmax, km] = [read('y'), read('x')];
        if (vmax === null || km === null) {
            return;
        }
        const points = [];
        for (let x = 0; x <= PLOT.width; x += STEP) {
            const concentration = this.axes.x.value(x);
            points.push([concentration, (vmax * concentration) / (km + concentration)]);
        }
        this.drawCurve(points, `qtubio-fit qtubio-fit${series}`);
    }

    /**
     * Draw lines at the selected number, and at the absorbance of a sample.
     *
     * @param {number} index Index of the number.
     */
    drawGuides(index) {
        const {axis, level} = this.view.quantities[index];
        const value = this.valueOf(index);
        const across = axis === 'y' ? value : level;
        if (across !== null) {
            const y = PLOT.height - this.axes.y.position(across);
            draw(this.plot, 'line', {'class': 'qtubio-guide', 'x1': 0, 'x2': PLOT.width, 'y1': y, 'y2': y});
        }
        if (axis === 'x' && value !== null) {
            const x = this.axes.x.position(value);
            draw(this.plot, 'line', {'class': 'qtubio-guide', 'x1': x, 'x2': x, 'y1': 0, 'y2': PLOT.height});
        }
    }

    /**
     * What screen readers say about a number.
     *
     * @param {number} index Index of the number.
     * @returns {string}
     */
    describe(index) {
        const {name} = this.view.quantities[index];
        const value = this.valueOf(index);
        return value === null ? text('quantityempty', name) : text('quantityset', {name, value});
    }

    /**
     * Set a number to a position on its axis.
     *
     * @param {number} index Index of the number.
     * @param {number} position Position from the start of the axis, in units of the drawing.
     */
    set(index, position) {
        const {axis} = this.view.quantities[index];
        const length = axis === 'x' ? PLOT.width : PLOT.height;
        // Numbers are above 0, so a linear axis is used from its first unit on.
        const start = this.view.logarithmic ? 0 : SMALL_STEP;
        const value = this.axes[axis].value(Math.max(start, Math.min(position, length)));
        this.write(index, String(Number(value.toPrecision(DIGITS))));
    }

    /**
     * Write a number into its field.
     *
     * @param {number} index Index of the number.
     * @param {string} value Number, or an empty string to remove it.
     */
    write(index, value) {
        const field = this.fields[index];
        field.value = value;
        field.dispatchEvent(new Event('change', {bubbles: true}));
        this.stage.announce(this.describe(index));
    }

    /**
     * Handle a key on a box.
     *
     * @param {number} index Index of the number.
     * @param {string} key Key.
     * @param {boolean} shift Whether Shift is held.
     * @returns {boolean} Whether the key was used.
     */
    handleKey(index, key, shift) {
        if (key === 'Backspace' || key === 'Delete') {
            this.write(index, '');
            return true;
        }
        const direction = {ArrowUp: 1, ArrowDown: -1}[key];
        if (!direction) {
            return false;
        }
        const {axis} = this.view.quantities[index];
        const value = this.valueOf(index);
        // The first key puts the number in the middle of its axis.
        const position = value === null
            ? (axis === 'x' ? PLOT.width : PLOT.height) / 2
            : this.axes[axis].position(value) + direction * (shift ? SMALL_STEP : STEP);
        this.set(index, position);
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
    new Diagram(root, view);
};
