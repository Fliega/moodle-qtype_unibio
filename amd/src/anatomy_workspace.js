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
 * Shows images and lets the student put labels on them.
 *
 * @module     qtype_unibio/anatomy_workspace
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Stage, draw, frameOf, loadImages, shorten, text, textWidth} from 'qtype_unibio/stage';

/** The drawing is laid out for images of this width; everything drawn over other images is scaled to look the same. */
const WIDTH = 800;

/** How far an arrow key moves a label, and how far with Shift. */
const STEP = 5;
const SMALL_STEP = 1;

/** Position of the text next to the point it labels. */
const TEXT_X = 14;
const TEXT_HEIGHT = 22;

/** A position in a field: the number of the image, which may be missing if there is only one, then x and y. */
const POSITION = /^\s*(?:(\d{1,2})\s*:)?\s*(\d{1,5})\s*[,;\s]\s*(\d{1,5})\s*$/;

/**
 * The images of a question.
 */
class LabelledImages {
    /**
     * Draw a task.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {Object} view Task from the server.
     * @param {HTMLImageElement[]} images Loaded images in the order of the layers.
     */
    constructor(root, view, images) {
        this.view = view;
        this.images = images;
        this.frames = images.map(frameOf);
        this.fields = view.labels.map(({id}) => root.querySelector(`[data-qtubio-field="${id}"]`));
        this.tiles = [...root.querySelectorAll('[data-qtubio-tile]')];
        this.tabs = [...root.querySelectorAll('[data-qtubio-layer]')];
        this.editable = this.fields.some((field) => !field.readOnly);
        this.current = null;
        this.layer = 0;
        this.stage = new Stage(root, images[0].naturalWidth, false);
        this.pictures = images.map((image, index) => draw(this.stage.svg, 'image', {
            'href': image.src,
            'width': image.naturalWidth,
            'height': image.naturalHeight,
            'role': 'img',
            'aria-label': image.alt,
            'data-qtubio-picture': index + 1,
        }));
        this.areas = view.solution.map((area) => this.drawArea(area));
        this.pins = view.labels.map(({name}, index) => {
            const onKey = (item, key, shift) => this.handleKey(index, key, shift);
            const group = this.stage.addGroup(name, this.editable ? onKey : null, true);
            return {group, element: group.add(this.editable).element};
        });
        const first = this.fields.map((field) => this.read(field)).find((position) => position !== null);
        this.showLayer(first ? first.layer : 0);
        this.connect(root);
    }

    /**
     * Follow the fields, the buttons and clicks on the image.
     *
     * @param {HTMLElement} root Wrapper of the task.
     */
    connect(root) {
        this.tabs.forEach((tab, index) => tab.addEventListener('click', () => {
            this.showLayer(index);
            this.stage.announce(text('layershown', this.view.layers[index].name));
        }));
        if (!this.editable) {
            return;
        }
        this.fields.forEach((field, index) => {
            field.addEventListener('change', () => this.refresh());
            field.addEventListener('focus', () => this.choose(index));
        });
        this.tiles.forEach((tile, index) => tile.addEventListener('click', (event) => {
            this.choose(index);
            // A click without a pointer comes from the keyboard or a screen reader, which cannot point at the image.
            if (event.detail === 0) {
                this.placeByKeyboard(index);
            } else {
                this.stage.announce(text('labelchosen', this.view.labels[index].name));
            }
        }));
        root.querySelector('[data-qtubio-remove]').addEventListener('click', () => {
            if (this.current !== null) {
                this.put(this.current, null);
            }
        });
        this.stage.svg.addEventListener('click', (event) => this.handleClick(event));
    }

    /**
     * Factor from the standard layout to the pixels of the image shown.
     *
     * @returns {number}
     */
    get scale() {
        return this.images[this.layer].naturalWidth / WIDTH;
    }

    /**
     * Read a field.
     *
     * @param {HTMLInputElement} field Field.
     * @returns {{layer: number, x: number, y: number}|null} The layer counts from 0. Null if the field has no position.
     */
    read(field) {
        const found = POSITION.exec(field.value);
        if (!found) {
            return null;
        }
        const layer = found[1] === undefined && this.images.length === 1 ? 0 : Number(found[1]) - 1;
        return this.images[layer] ? {layer, x: Number(found[2]), y: Number(found[3])} : null;
    }

    /**
     * Show one of the images.
     *
     * @param {number} index Index of the image.
     */
    showLayer(index) {
        this.layer = index;
        this.pictures.forEach((picture, position) => this.toggle(picture, position === index));
        this.areas.forEach(({element, layer}) => this.toggle(element, layer === index));
        this.tabs.forEach((tab, position) => tab.setAttribute('aria-pressed', position === index));
        this.stage.resize(this.images[index].naturalWidth, this.images[index].naturalHeight);
        this.refresh();
    }

    /**
     * Show or hide a part of the drawing.
     *
     * @param {SVGElement} element Element.
     * @param {boolean} visible Whether to show it.
     */
    toggle(element, visible) {
        if (visible) {
            element.removeAttribute('display');
        } else {
            element.setAttribute('display', 'none');
        }
    }

    /**
     * Draw the area of a right answer.
     *
     * @param {Object} area Area from the server.
     * @returns {{element: SVGElement, layer: number}}
     */
    drawArea(area) {
        const {layer, label, radius} = area;
        const place = ([x, y]) => {
            const point = this.frames[layer - 1].show({x, y});
            return [point.x, point.y];
        };
        const corners = area.corners.map(place);
        const centre = corners.length ? null : place(area.centre);
        const element = draw(this.stage.svg, 'g', {'class': 'qtubio-area'});
        const scale = this.images[layer - 1].naturalWidth / WIDTH;
        // The outline keeps its width on large images.
        const line = {'vector-effect': 'non-scaling-stroke'};
        if (corners.length) {
            draw(element, 'polygon', {...line, points: corners.map((corner) => corner.join(',')).join(' ')});
        } else {
            draw(element, 'circle', {...line, cx: centre[0], cy: centre[1], r: radius});
        }
        const points = corners.length ? corners : [[centre[0], centre[1] - radius]];
        const top = points.reduce((highest, point) => (point[1] < highest[1] ? point : highest));
        const caption = draw(element, 'g', {
            transform: `translate(${top[0]} ${Math.max(top[1], TEXT_HEIGHT * scale)}) scale(${scale})`,
        });
        const width = textWidth(shorten(label));
        draw(caption, 'rect', {'class': 'qtubio-caption', 'x': -width / 2, 'y': -TEXT_HEIGHT, width, 'height': TEXT_HEIGHT});
        draw(caption, 'text', {y: -TEXT_HEIGHT / 2}, shorten(label));
        return {element, layer: layer - 1};
    }

    /**
     * Draw the labels where the fields say.
     */
    refresh() {
        this.pins.forEach(({group, element}, index) => {
            const position = this.read(this.fields[index]);
            const visible = position !== null && position.layer === this.layer;
            this.toggle(group.element, visible);
            this.tiles[index]?.classList.toggle('qtubio-used', position !== null);
            if (visible) {
                this.drawPin(element, position, shorten(this.view.labels[index].name));
                element.setAttribute('aria-label', this.describe(index, position));
            }
        });
    }

    /**
     * Draw a label.
     *
     * @param {SVGElement} element Element of the label.
     * @param {Object} position Position.
     * @param {string} name Text.
     */
    drawPin(element, position, name) {
        const {x, y} = this.frames[position.layer].show(position);
        element.replaceChildren();
        element.setAttribute('transform', `translate(${x} ${y}) scale(${this.scale})`);
        const width = textWidth(name);
        // The text goes to the side with more space.
        const side = x / this.scale > WIDTH / 2 ? -1 : 1;
        draw(element, 'line', {'class': 'qtubio-line', 'x1': 0, 'y1': 0, 'x2': side * TEXT_X, 'y2': 0});
        draw(element, 'rect', {
            'class': 'qtubio-shape',
            'x': side > 0 ? TEXT_X : -TEXT_X - width,
            'y': -TEXT_HEIGHT / 2,
            width,
            'height': TEXT_HEIGHT,
            'rx': 3,
        });
        draw(element, 'text', {x: side * (TEXT_X + width / 2), y: 0}, name);
        draw(element, 'circle', {'class': 'qtubio-point', 'r': 5});
        draw(element, 'circle', {'class': 'qtubio-centre', 'r': 1.5});
    }

    /**
     * What screen readers say about a label.
     *
     * @param {number} index Index of the label.
     * @param {Object} position Position.
     * @returns {string}
     */
    describe(index, position) {
        const {layer, x, y} = position;
        return text('pinat', {label: this.view.labels[index].name, layer: this.view.layers[layer].name, x, y});
    }

    /**
     * Make a label the one that the next click places.
     *
     * @param {number} index Index of the label.
     */
    choose(index) {
        this.current = index;
        this.tiles.forEach((tile, position) => tile.setAttribute('aria-pressed', position === index));
        this.pins.forEach(({group}, position) => {
            if (position === index) {
                group.select(0);
            } else {
                group.items[0].element.removeAttribute('aria-current');
            }
        });
        const position = this.read(this.fields[index]);
        if (position && position.layer !== this.layer) {
            this.showLayer(position.layer);
        }
    }

    /**
     * Move the focus to a label, and put it in the middle of the image if it has no position yet.
     *
     * @param {number} index Index of the label.
     */
    placeByKeyboard(index) {
        if (this.read(this.fields[index]) === null) {
            const {width, height} = this.frames[this.layer];
            this.put(index, {layer: this.layer, x: width / 2, y: height / 2});
        }
        this.pins[index].group.select(0, true);
    }

    /**
     * Put a label somewhere.
     *
     * @param {number} index Index of the label.
     * @param {Object|null} position Position, or null to remove the label.
     */
    put(index, position) {
        const field = this.fields[index];
        if (position === null) {
            field.value = '';
            this.stage.announce(text('pinremoved', this.view.labels[index].name));
        } else {
            const {width, height} = this.frames[position.layer];
            const x = Math.round(Math.max(0, Math.min(position.x, width)));
            const y = Math.round(Math.max(0, Math.min(position.y, height)));
            field.value = `${this.images.length > 1 ? `${position.layer + 1}: ` : ''}${x}, ${y}`;
            this.stage.announce(this.describe(index, {layer: position.layer, x, y}));
        }
        field.dispatchEvent(new Event('change', {bubbles: true}));
    }

    /**
     * Handle a click on the drawing.
     *
     * @param {MouseEvent} event Event.
     */
    handleClick(event) {
        const item = this.stage.find(event.target);
        if (item) {
            this.choose(this.pins.findIndex(({group}) => group === item.group));
            return;
        }
        if (this.current === null) {
            this.stage.announce(text('chooselabel'));
            return;
        }
        const {x, y} = this.frames[this.layer].locate(this.stage.pointOf(event));
        this.put(this.current, {layer: this.layer, x, y});
        this.pins[this.current].group.select(0, true);
    }

    /**
     * Handle a key on a label.
     *
     * @param {number} index Index of the label.
     * @param {string} key Key.
     * @param {boolean} shift Whether Shift is held.
     * @returns {boolean} Whether the key was used.
     */
    handleKey(index, key, shift) {
        if (key === 'Backspace' || key === 'Delete') {
            this.put(index, null);
            this.tiles[index].focus();
            return true;
        }
        const direction = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1]}[key];
        if (!direction) {
            return false;
        }
        const position = this.read(this.fields[index]);
        // At least one pixel, or a small image would swallow the key.
        const step = Math.max(1, (shift ? SMALL_STEP : STEP) * this.scale);
        this.put(index, {
            layer: position.layer,
            x: position.x + direction[0] * step,
            y: position.y + direction[1] * step,
        });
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
    new LabelledImages(root, view, await loadImages(root));
};
