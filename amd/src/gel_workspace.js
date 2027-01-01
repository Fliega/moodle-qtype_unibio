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
 * Draws a gel with the bands the student puts into its lanes.
 *
 * @module     qtype_unibio/gel_workspace
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Stage, draw, niceStep, text} from 'qtype_unibio/stage';

/** Where the wells are, and the space below the dye front. */
const TOP = 60;
const BOTTOM = 16;

/** Least width of the drawing. A narrower one would be enlarged, and the gel would not fit into the window. */
const MIN_WIDTH = 640;

/** Width of the scale, of a lane, and of a lane with sizes next to its bands. */
const SCALE_WIDTH = 48;
const LANE_WIDTH = 80;
const GIVEN_WIDTH = 124;

/** Space between two lanes. */
const GAP = 6;

/** Size of a band. */
const BAND_WIDTH = 50;
const BAND_HEIGHT = 6;

/** Least distance between two sizes next to the bands; those in between are left out. */
const TEXT_HEIGHT = 13;

/** Numbers on the scale: at most this many. */
const TICKS = 12;

/** How far an arrow key moves a band, and how far with Shift. */
const STEP = 5;
const SMALL_STEP = 1;

/**
 * Cut a name so that it fits above a lane.
 *
 * @param {string} name Name.
 * @param {number} width Width of the lane.
 * @returns {string}
 */
const cut = (name, width) => {
    const letters = Math.floor(width / 8);
    return name.length > letters ? `${name.slice(0, letters - 1)}…` : name;
};

/**
 * The gel of a question.
 */
class Gel {
    /**
     * Draw a task.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {Object} view Task from the server.
     */
    constructor(root, view) {
        this.view = view;
        this.fields = view.lanes.map(({id}) => root.querySelector(`[data-qtubio-field="${id}"]`));
        this.editable = this.fields.some((field) => field && !field.readOnly);
        this.ladder = view.lanes.flatMap(({bands}) => bands ?? []).sort((a, b) => a.distance - b.distance);
        this.selected = null;
        const widths = view.lanes.map(({bands}) => (bands ? GIVEN_WIDTH : LANE_WIDTH));
        const width = widths.reduce((sum, laneWidth) => sum + laneWidth + GAP, SCALE_WIDTH);
        this.stage = new Stage(root, Math.max(MIN_WIDTH, width), false);
        this.stage.setHeight(TOP + view.length + BOTTOM);
        this.drawScale();
        let x = SCALE_WIDTH;
        this.lanes = view.lanes.map((lane, index) => {
            const drawn = this.drawLane(lane, index, x, widths[index]);
            x += widths[index] + GAP;
            return drawn;
        });
        this.refresh();
        if (this.editable) {
            this.connect(root);
        }
    }

    /**
     * Follow the fields, the button and clicks on the lanes.
     *
     * @param {HTMLElement} root Wrapper of the task.
     */
    connect(root) {
        this.fields.forEach((field) => field?.addEventListener('change', () => this.refresh()));
        this.stage.svg.addEventListener('focusin', (event) => this.follow(this.stage.find(event.target)));
        this.stage.svg.addEventListener('click', (event) => {
            const item = this.stage.find(event.target);
            const lane = this.lanes.findIndex(({group}) => group === item?.group);
            if (this.fields[lane] && item.group.current === 0) {
                this.add(lane, this.stage.pointOf(event).y - TOP);
            }
        });
        root.querySelector('[data-qtubio-remove]').addEventListener('click', () => {
            const {lane, index} = this.selected ?? {};
            if (index > 0) {
                this.remove(lane, index - 1);
            }
        });
    }

    /**
     * Remember the item with the focus, which the button refers to. Only one lane shows a selection.
     *
     * @param {Object|undefined} item Item.
     */
    follow(item) {
        const lane = this.lanes.findIndex(({group}) => group === item?.group);
        if (lane < 0) {
            return;
        }
        this.selected = this.fields[lane] ? {lane, index: item.group.items.indexOf(item)} : null;
        this.lanes.filter(({group}) => group !== item.group).forEach(({group}) => {
            group.items.forEach(({element}) => element.removeAttribute('aria-current'));
        });
    }

    /**
     * Draw the scale with the distances from the wells.
     */
    drawScale() {
        const scale = draw(this.stage.svg, 'g', {'class': 'qtubio-decoration', 'aria-hidden': 'true'});
        const x = SCALE_WIDTH - 8;
        const line = {'class': 'qtubio-line', 'x2': x};
        draw(scale, 'line', {...line, x1: x, y1: TOP, y2: TOP + this.view.length});
        const step = niceStep(this.view.length, TICKS);
        for (let distance = 0; distance <= this.view.length; distance += step) {
            draw(scale, 'line', {...line, x1: x - 5, y1: TOP + distance, y2: TOP + distance});
            draw(scale, 'text', {'class': 'qtubio-end', 'x': x - 8, 'y': TOP + distance}, distance);
        }
    }

    /**
     * Draw a lane with its head.
     *
     * @param {Object} lane Lane.
     * @param {number} index Index of the lane.
     * @param {number} x Left edge.
     * @param {number} width Width.
     * @returns {Object} The group of the lane and the middle of its bands.
     */
    drawLane(lane, index, x, width) {
        const centre = x + LANE_WIDTH / 2;
        const head = draw(this.stage.svg, 'g', {'class': 'qtubio-decoration', 'aria-hidden': 'true'});
        draw(head, 'text', {x: x + width / 2, y: 12}, index + 1);
        draw(head, 'text', {x: x + width / 2, y: 30}, cut(lane.title, width));
        const onKey = this.fields[index] && this.editable ? (item, key, shift) => this.handleKey(index, item, key, shift) : null;
        const group = this.stage.addGroup(lane.name, onKey, true);
        const {element} = group.add(onKey !== null);
        draw(element, 'rect', {'class': 'qtubio-shape', x, 'y': TOP - 8, width, 'height': this.view.length + 16, 'rx': 3});
        draw(element, 'rect', {
            'class': 'qtubio-well',
            'x': centre - BAND_WIDTH / 2,
            'y': TOP - 8,
            'width': BAND_WIDTH,
            'height': 8,
        });
        return {group, centre};
    }

    /**
     * Distances of the bands in a lane. Like on the server, anything that is not a distance on the gel is left out.
     *
     * @param {number} index Index of the lane.
     * @returns {number[]}
     */
    bandsOf(index) {
        const {bands} = this.view.lanes[index];
        if (bands) {
            return bands.map(({distance}) => distance);
        }
        const {value} = this.fields[index];
        if (!/^[\d\s,;.]+$/.test(value)) {
            return [];
        }
        const distances = (value.match(/\d+(?:\.\d+)?/g) ?? []).map(Number)
            .filter((distance) => distance <= this.view.length).map(Math.round);
        return [...new Set(distances)].sort((a, b) => a - b).slice(0, this.view.maxbands);
    }

    /**
     * Draw the bands the fields contain.
     */
    refresh() {
        this.lanes.forEach(({group, centre}, index) => {
            const {name, bands: given} = this.view.lanes[index];
            const bands = this.bandsOf(index);
            const hadFocus = group.hasFocus();
            while (group.items.length > bands.length + 1) {
                group.removeLast();
            }
            while (group.items.length < bands.length + 1) {
                group.add(!given && this.editable);
            }
            const label = bands.length ? text('lanefilled', {lane: name, count: bands.length}) : text('laneempty', name);
            group.items[0].element.setAttribute('aria-label', label);
            let free = 0;
            bands.forEach((distance, position) => {
                const {element} = group.items[position + 1];
                element.replaceChildren();
                this.drawBand(element, centre, distance);
                element.setAttribute('aria-label', this.describe(index, position, distance));
                if (given && TOP + distance >= free) {
                    const at = {'class': 'qtubio-size', 'x': centre + BAND_WIDTH / 2 + 5, 'y': TOP + distance};
                    draw(element, 'text', at, given[position].size);
                    free = TOP + distance + TEXT_HEIGHT;
                }
            });
            if (group.current >= group.items.length) {
                group.select(group.items.length - 1, hadFocus);
            }
        });
    }

    /**
     * Draw a band.
     *
     * @param {SVGElement} parent Parent.
     * @param {number} centre Middle of the band.
     * @param {number} distance Distance from the wells.
     */
    drawBand(parent, centre, distance) {
        const box = (margin) => ({
            x: centre - BAND_WIDTH / 2 - margin,
            y: TOP + distance - BAND_HEIGHT / 2 - margin,
            width: BAND_WIDTH + 2 * margin,
            height: BAND_HEIGHT + 2 * margin,
            rx: 2,
        });
        draw(parent, 'rect', {'class': 'qtubio-band', ...box(0)});
        draw(parent, 'rect', {'class': 'qtubio-ring', ...box(3)});
    }

    /**
     * What screen readers say about a band: what others see when they compare it with the ladder.
     *
     * @param {number} index Index of the lane.
     * @param {number} position Index of the band.
     * @param {number} distance Distance from the wells.
     * @returns {string}
     */
    describe(index, position, distance) {
        const {name, bands} = this.view.lanes[index];
        return bands ? text('bandgiven', bands[position]) : text('band', {lane: name, distance, place: this.placeOf(distance)});
    }

    /**
     * Where a distance is on the ladder.
     *
     * @param {number} distance Distance from the wells.
     * @returns {string}
     */
    placeOf(distance) {
        const level = this.ladder.find((band) => band.distance === distance);
        if (level) {
            return text('place:level', level.size);
        }
        const larger = this.ladder.filter((band) => band.distance < distance).pop();
        const smaller = this.ladder.find((band) => band.distance > distance);
        if (larger && smaller) {
            return text('place:between', {large: larger.size, small: smaller.size});
        }
        if (larger) {
            return text('place:below', larger.size);
        }
        return smaller ? text('place:above', smaller.size) : text('place:none');
    }

    /**
     * Write the bands of a lane into its field.
     *
     * @param {number} index Index of the lane.
     * @param {number[]} bands Distances.
     */
    write(index, bands) {
        const field = this.fields[index];
        field.value = [...bands].sort((a, b) => a - b).join(', ');
        field.dispatchEvent(new Event('change', {bubbles: true}));
    }

    /**
     * Move the focus to a band and say where it is.
     *
     * @param {number} index Index of the lane.
     * @param {number} distance Distance of the band.
     */
    show(index, distance) {
        const position = this.bandsOf(index).indexOf(distance);
        this.lanes[index].group.select(position + 1, true);
        this.stage.announce(this.describe(index, position, distance));
    }

    /**
     * Add a band. If there is one already, it gets the focus.
     *
     * @param {number} index Index of the lane.
     * @param {number} distance Distance from the wells.
     */
    add(index, distance) {
        const rounded = Math.round(Math.max(0, Math.min(distance, this.view.length)));
        const bands = this.bandsOf(index);
        if (!bands.includes(rounded)) {
            if (bands.length >= this.view.maxbands) {
                this.stage.announce(text('bandsfull'));
                return;
            }
            this.write(index, [...bands, rounded]);
        }
        this.show(index, rounded);
    }

    /**
     * Remove a band.
     *
     * @param {number} index Index of the lane.
     * @param {number} position Index of the band.
     */
    remove(index, position) {
        const bands = this.bandsOf(index);
        const [distance] = bands.splice(position, 1);
        this.write(index, bands);
        // The lane is still there if this was the last band.
        this.lanes[index].group.select(Math.min(position + 1, bands.length), true);
        this.stage.announce(text('bandremoved', {lane: this.view.lanes[index].name, distance}));
    }

    /**
     * Move a band. It jumps over others, because two bands at the same place are one.
     *
     * @param {number} index Index of the lane.
     * @param {number} position Index of the band.
     * @param {number} change Change of the distance.
     */
    moveBand(index, position, change) {
        const bands = this.bandsOf(index);
        const [distance] = bands.splice(position, 1);
        let target = Math.max(0, Math.min(distance + change, this.view.length));
        while (bands.includes(target)) {
            target += Math.sign(change);
        }
        if (target < 0 || target > this.view.length) {
            target = distance;
        }
        this.write(index, [...bands, target]);
        this.show(index, target);
    }

    /**
     * Handle a key in a lane.
     *
     * @param {number} index Index of the lane.
     * @param {number} item Index of the item: 0 for the lane, then its bands.
     * @param {string} key Key.
     * @param {boolean} shift Whether Shift is held.
     * @returns {boolean} Whether the key was used.
     */
    handleKey(index, item, key, shift) {
        if (item === 0) {
            if (key !== 'Enter' && key !== ' ') {
                return false;
            }
            this.add(index, this.view.length / 2);
            return true;
        }
        if (key === 'Backspace' || key === 'Delete') {
            this.remove(index, item - 1);
            return true;
        }
        const direction = {ArrowUp: -1, ArrowDown: 1}[key];
        if (!direction) {
            return false;
        }
        this.moveBand(index, item - 1, direction * (shift ? SMALL_STEP : STEP));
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
    new Gel(root, view);
};
