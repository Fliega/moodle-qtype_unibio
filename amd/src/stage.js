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
 * An SVG drawing that can be used with the keyboard and a screen reader.
 *
 * A stage has groups, and a group has items. Each group is one stop of the Tab key; arrow keys move between items. All modes
 * draw on a stage, so keys, zoom and announcements are the same everywhere.
 *
 * @module     qtype_unibio/stage
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SVG = 'http://www.w3.org/2000/svg';

/** Longest name in a drawing; the full one is in the fields and in the name for screen readers. */
const NAME_LENGTH = 24;

/** Zoom levels in percent. */
const ZOOM = [100, 150, 200, 300];

/**
 * Add an SVG element.
 *
 * @param {Element} parent Parent.
 * @param {string} name Name of the element.
 * @param {Object} attributes Attributes.
 * @param {string} text Text content.
 * @returns {SVGElement}
 */
export const draw = (parent, name, attributes = {}, text = '') => {
    const element = document.createElementNS(SVG, name);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
    element.textContent = text;
    parent.append(element);
    return element;
};

/**
 * A string that was loaded before.
 *
 * @param {string} key Name of the string.
 * @param {*} a Data for the string.
 * @returns {string}
 */
export const text = (key, a) => M.util.get_string(key, 'qtype_unibio', a);

/**
 * The entry that follows the current one in a list, for keys that go through the choices.
 *
 * @param {string[]} choices Choices.
 * @param {string} current Current entry; may be missing in the list.
 * @returns {string|undefined} Undefined if there are no choices.
 */
export const following = (choices, current) => choices[(choices.indexOf(current) + 1) % choices.length];

/**
 * A name that fits into a drawing.
 *
 * @param {string} name Name.
 * @returns {string}
 */
export const shorten = (name) => (name.length > NAME_LENGTH ? `${name.slice(0, NAME_LENGTH - 1)}…` : name);

/**
 * Width of a box for a text. The drawing is hidden while it is made, so the browser cannot measure the text.
 *
 * @param {string} name Text.
 * @returns {number}
 */
export const textWidth = (name) => 14 + [...name].reduce((sum, letter) => sum + (letter > '\u2e80' ? 14 : 8), 0);

/**
 * Distance between two numbers on a scale: 1, 2 or 5 with zeros.
 *
 * @param {number} length Length of the scale.
 * @param {number} count Most steps.
 * @returns {number}
 */
export const niceStep = (length, count) => {
    const power = 10 ** Math.floor(Math.log10(length / count));
    return [1, 2, 5, 10].map((factor) => factor * power).find((step) => length / step <= count);
};

/**
 * Wait for the images of a task.
 *
 * @param {HTMLElement} root Wrapper of the task.
 * @returns {Promise<HTMLImageElement[]>} Images; the promise fails if one cannot be loaded.
 */
export const loadImages = async(root) => {
    const images = [...root.querySelectorAll('[data-qtubio-image]')];
    await Promise.all(images.map((image) => image.decode()));
    return images;
};

/**
 * How positions of the uploaded image, which the fields and the server use, relate to the image shown, which can be tilted.
 *
 * @param {HTMLImageElement} image Loaded image.
 * @returns {{width: number, height: number, matrix: string, show: Function, locate: Function}} Size of the uploaded image, an
 *     SVG transformation, and functions that convert a point with x and y to the image shown and back.
 */
export const frameOf = (image) => {
    const {qtubioFrame: numbers} = image.dataset;
    const [a, b, c, d, e, f, width, height] = numbers
        ? numbers.split(' ').map(Number)
        : [1, 0, 0, 1, 0, 0, image.naturalWidth, image.naturalHeight];
    return {
        width,
        height,
        matrix: `matrix(${[a, b, c, d, e, f].join(' ')})`,
        show: ({x, y}) => ({x: a * x + c * y + e, y: b * x + d * y + f}),
        // The inverse of a rotation has the same numbers in other places.
        locate: ({x, y}) => ({x: a * (x - e) + b * (y - f), y: c * (x - e) + d * (y - f)}),
    };
};

/**
 * Items that belong together, such as the bases of a strand.
 */
class Group {
    /**
     * Create a group.
     *
     * @param {Stage} stage Stage.
     * @param {string} name Name for screen readers.
     * @param {Function|null} onKey Called with the index of the item, the key and whether Shift is held; returns whether the
     *     key was used.
     * @param {boolean} keysFirst Whether onKey gets the arrow keys instead of moving between items.
     */
    constructor(stage, name, onKey, keysFirst) {
        this.stage = stage;
        this.onKey = onKey;
        this.keysFirst = keysFirst;
        this.items = [];
        this.current = 0;
        this.element = draw(stage.svg, 'g', {'role': 'group', 'aria-label': name});
    }

    /**
     * Add an item at the end.
     *
     * @param {boolean} editable Whether the student can change the item.
     * @returns {{element: SVGElement, x: number, y: number}}
     */
    add(editable) {
        const element = draw(this.element, 'g', {
            'class': 'qtubio-item',
            'role': editable ? 'button' : 'img',
            'tabindex': this.items.length === this.current ? 0 : -1,
        });
        const item = {element, group: this, x: 0, y: 0};
        this.items.push(item);
        return item;
    }

    /**
     * Remove the last item.
     */
    removeLast() {
        this.items.pop().element.remove();
    }

    /**
     * Make an item the one that keys, tiles and the Tab key refer to.
     *
     * @param {number} index Index; the nearest one is used if there is no such item.
     * @param {boolean} focus Whether to move the focus there.
     */
    select(index, focus = false) {
        this.current = Math.max(0, Math.min(index, this.items.length - 1));
        this.items.forEach(({element}, position) => {
            element.setAttribute('tabindex', position === this.current ? 0 : -1);
            if (this.onKey && position === this.current) {
                element.setAttribute('aria-current', 'true');
            } else {
                element.removeAttribute('aria-current');
            }
        });
        if (focus && this.items.length) {
            this.items[this.current].element.focus();
        }
    }

    /**
     * Whether the focus is on an item of this group.
     *
     * @returns {boolean}
     */
    hasFocus() {
        return this.element.contains(document.activeElement);
    }
}

/**
 * The drawing with its zoom buttons and live region.
 */
export class Stage {
    /**
     * Create a stage in the part of the page made by the template qtype_unibio/stage.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {number} width Width in units of the drawing, also its largest width in pixels without zoom.
     * @param {boolean} rows Whether the up and down keys go to the nearest item above or below. If not, they go to the item
     *     before or after, like the left and right keys.
     */
    constructor(root, width, rows) {
        this.width = width;
        this.rows = rows;
        this.groups = [];
        this.zoom = 0;
        this.svg = root.querySelector('[data-qtubio-svg]');
        this.live = root.querySelector('[data-qtubio-live]');
        this.svg.addEventListener('keydown', (event) => this.handleKey(event));
        this.svg.addEventListener('click', (event) => {
            const item = this.find(event.target);
            item?.group.select(item.group.items.indexOf(item), true);
        });
        root.querySelectorAll('[data-qtubio-zoom]').forEach((button) => {
            button.addEventListener('click', () => this.changeZoom(Number(button.dataset.qtubioZoom)));
        });
    }

    /**
     * Set the height of the drawing.
     *
     * @param {number} height Height in units of the drawing.
     */
    setHeight(height) {
        this.resize(this.width, height);
    }

    /**
     * Set the size of the drawing.
     *
     * @param {number} width Width in units of the drawing.
     * @param {number} height Height.
     */
    resize(width, height) {
        this.width = width;
        this.svg.style.setProperty('--qtubio-width', `${width}px`);
        this.svg.setAttribute('viewBox', `0 0 ${this.width} ${height}`);
    }

    /**
     * Add a group.
     *
     * @param {string} name Name for screen readers.
     * @param {Function|null} onKey Called with the index of the item and the key; null if the group cannot be changed.
     * @param {boolean} keysFirst Whether onKey gets the arrow keys instead of moving between items.
     * @returns {Group}
     */
    addGroup(name, onKey = null, keysFirst = false) {
        const group = new Group(this, name, onKey, keysFirst);
        this.groups.push(group);
        return group;
    }

    /**
     * Remove everything from the drawing.
     */
    clear() {
        this.svg.replaceChildren();
        this.groups = [];
    }

    /**
     * Tell screen readers about a change.
     *
     * @param {string} message Message.
     */
    announce(message) {
        // The same text twice would not be read again.
        this.live.textContent = this.live.textContent === message ? `${message}\u00a0` : message;
    }

    /**
     * Where a click is in the drawing.
     *
     * @param {MouseEvent} event Event.
     * @returns {{x: number, y: number}} Position in units of the drawing.
     */
    pointOf(event) {
        return new DOMPoint(event.clientX, event.clientY).matrixTransform(this.svg.getScreenCTM().inverse());
    }

    /**
     * Find the item an element belongs to.
     *
     * @param {Element} element Element.
     * @returns {Object|undefined}
     */
    find(element) {
        const target = element.closest('.qtubio-item');
        return this.groups.flatMap((group) => group.items).find((item) => item.element === target);
    }

    /**
     * Handle a key.
     *
     * @param {KeyboardEvent} event Event.
     */
    handleKey(event) {
        const item = this.find(event.target);
        if (!item || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }
        const index = item.group.items.indexOf(item);
        const useKey = () => item.group.onKey?.(index, event.key, event.shiftKey);
        const move = () => this.move(item, index, event.key);
        const [first, second] = item.group.keysFirst ? [useKey, move] : [move, useKey];
        if (first() || this.zoomByKey(event.key) || second()) {
            event.preventDefault();
        }
    }

    /**
     * Move the focus with a key.
     *
     * @param {Object} item Item with the focus.
     * @param {number} index Its index in the group.
     * @param {string} key Key.
     * @returns {boolean} Whether the key moves the focus.
     */
    move(item, index, key) {
        const vertical = {ArrowUp: -1, ArrowDown: 1}[key];
        if (vertical && this.rows) {
            const next = this.nearest(item, vertical);
            next?.group.select(next.group.items.indexOf(next), true);
            return true;
        }
        const targets = {
            ArrowLeft: index - 1,
            ArrowUp: index - 1,
            ArrowRight: index + 1,
            ArrowDown: index + 1,
            Home: 0,
            End: item.group.items.length - 1,
        };
        if (!(key in targets)) {
            return false;
        }
        item.group.select(targets[key], true);
        return true;
    }

    /**
     * The nearest item in the next row above or below.
     *
     * @param {Object} from Item.
     * @param {number} direction -1 for up, 1 for down.
     * @returns {Object|undefined}
     */
    nearest(from, direction) {
        const distance = (item) => [(item.y - from.y) * direction, Math.abs(item.x - from.x)];
        return this.groups.flatMap((group) => group.items)
            .filter((item) => distance(item)[0] > 0)
            .sort((a, b) => distance(a)[0] - distance(b)[0] || distance(a)[1] - distance(b)[1])[0];
    }

    /**
     * Zoom with a key.
     *
     * @param {string} key Key.
     * @returns {boolean} Whether the key changes the zoom.
     */
    zoomByKey(key) {
        const change = {'+': 1, '=': 1, '-': -1, '0': 0}[key];
        if (change === undefined) {
            return false;
        }
        this.changeZoom(change);
        document.activeElement.scrollIntoView({block: 'nearest', inline: 'nearest'});
        return true;
    }

    /**
     * Change the zoom by one level.
     *
     * @param {number} change 1 for larger, -1 for smaller, 0 for the normal size.
     */
    changeZoom(change) {
        this.zoom = change === 0 ? 0 : Math.max(0, Math.min(this.zoom + change, ZOOM.length - 1));
        this.svg.style.setProperty('--qtubio-zoom', ZOOM[this.zoom] / 100);
        this.announce(text('zoomed', ZOOM[this.zoom]));
    }
}
