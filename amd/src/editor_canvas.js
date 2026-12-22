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
 * The drawing of the visual editor: areas on images, and the positions of the nodes of a pathway.
 *
 * @module     qtype_unibio/editor_canvas
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Stage, draw, shorten, text, textWidth} from 'qtype_unibio/stage';
import {listOf, make} from 'qtype_unibio/editor_fields';

/** Size of the drawing without an image. */
const WIDTH = 800;
const HEIGHT = 600;

/** How far an arrow key moves a point, and how far with Shift. */
const STEP = 5;
const SMALL_STEP = 1;

/** Radius of a new circle. */
const RADIUS = 30;

/** Height of a node. */
const NODE_HEIGHT = 34;

/**
 * Distance from a point to a side of a polygon.
 *
 * @param {number[]} point Point.
 * @param {number[]} from Start of the side.
 * @param {number[]} to End.
 * @returns {number}
 */
const distanceToSide = (point, from, to) => {
    const [dx, dy] = [to[0] - from[0], to[1] - from[1]];
    const share = ((point[0] - from[0]) * dx + (point[1] - from[1]) * dy) / (dx * dx + dy * dy || 1);
    const nearest = Math.max(0, Math.min(1, share));
    return Math.hypot(from[0] + nearest * dx - point[0], from[1] + nearest * dy - point[1]);
};

/**
 * The drawing. Each point that can be moved is a handle: a stop of the Tab key with functions that change the definition.
 */
export class Canvas {
    /**
     * Create the drawing.
     *
     * @param {HTMLElement} root Element with the buttons and the stage.
     * @param {Function} onChange Called after each change.
     */
    constructor(root, onChange) {
        this.root = root;
        this.onChange = onChange;
        this.stage = new Stage(root, WIDTH, false);
        this.current = 0;
        this.layer = 0;
        root.querySelectorAll('[data-qtubio-workspace]').forEach((element) => {
            element.hidden = false;
        });
        root.querySelectorAll('[data-qtubio-shape]').forEach((button) => {
            button.addEventListener('click', () => this.setShape(button.dataset.qtubioShape));
        });
        root.querySelector('[data-qtubio-addcorner]').addEventListener('click', () => this.addCorner());
        const {svg} = this.stage;
        svg.addEventListener('pointerdown', (event) => {
            const item = this.stage.find(event.target);
            this.moved = false;
            this.drag = item && event.button === 0 ? this.stage.groups.indexOf(item.group) : null;
        });
        svg.addEventListener('pointermove', (event) => this.handleDrag(event));
        svg.addEventListener('pointerup', () => this.endDrag());
        svg.addEventListener('pointercancel', () => this.endDrag());
        svg.addEventListener('click', (event) => this.handleClick(event));
    }

    /**
     * Show a definition.
     *
     * @param {Object} data Definition; it is changed in place.
     * @param {Object[]} files Uploaded images with name, url, width and height.
     */
    show(data, files) {
        if (data !== this.data) {
            this.data = data;
            this.current = 0;
            this.layer = this.layerOf(0) ?? 0;
        }
        this.files = files;
        this.isPathway = data.mode === 'pathway';
        this.render();
    }

    /**
     * Areas or nodes.
     *
     * @returns {Object[]}
     */
    get entities() {
        return listOf(this.data.entities).filter((entity) => entity !== null && typeof entity === 'object');
    }

    /**
     * Images of the definition.
     *
     * @returns {Object[]}
     */
    get layers() {
        return listOf(this.data.z_stack_layers).filter((layer) => layer !== null && typeof layer === 'object');
    }

    /**
     * Whether an area is on the image that is shown.
     *
     * @param {Object} entity Area.
     * @returns {boolean}
     */
    isShown(entity) {
        return this.layers.length < 2 || entity.z_layer === this.layers[this.layer]?.layer_id;
    }

    /**
     * Factor that keeps points and texts the same size on large images.
     *
     * @returns {number}
     */
    get scale() {
        return this.size[0] / WIDTH;
    }

    /**
     * Make an area the one that is changed.
     *
     * @param {number} index Index.
     */
    choose(index) {
        this.current = index;
        this.layer = this.layerOf(index) ?? this.layer;
        this.render();
    }

    /**
     * The image an area is on.
     *
     * @param {number} index Index of the area.
     * @returns {number|null} Index of the image, null if the area has none.
     */
    layerOf(index) {
        const layer = this.layers.findIndex(({layer_id: id}) => id === this.entities[index]?.z_layer);
        return layer < 0 ? null : layer;
    }

    /**
     * Draw everything.
     *
     * @param {number|null} focus Index of the handle that gets the focus.
     */
    render(focus = null) {
        this.layer = Math.max(0, Math.min(this.layer, this.layers.length - 1));
        const image = this.files.find(({name}) => name === this.layers[this.layer]?.filename);
        this.size = image ? [image.width, image.height] : [WIDTH, HEIGHT];
        this.stage.clear();
        this.stage.resize(...this.size);
        if (image) {
            draw(this.stage.svg, 'image', {href: image.url, width: image.width, height: image.height});
        } else if (!this.isPathway) {
            draw(this.stage.svg, 'text', {x: WIDTH / 2, y: HEIGHT / 2}, text('editor:imagefrom'));
        }
        this.renderButtons();
        if (this.isPathway) {
            listOf(this.data.relations).forEach((relation) => this.drawRelation(relation));
        } else {
            this.entities.forEach((entity) => this.isShown(entity) && this.drawArea(entity));
        }
        this.handles = this.isPathway ? this.nodeHandles() : this.areaHandles(this.entities[this.current]);
        this.handles.forEach((handle, index) => {
            const group = this.stage.addGroup(handle.name(), (item, key, shift) => this.handleKey(index, key, shift), true);
            const {element} = group.add(true);
            element.setAttribute('aria-label', handle.name());
            element.setAttribute('transform', `translate(${handle.x} ${handle.y}) scale(${this.scale})`);
            handle.draw(element);
        });
        if (focus !== null && this.handles.length) {
            this.stage.groups[Math.max(0, Math.min(focus, this.handles.length - 1))].select(0, true);
        }
    }

    /**
     * Update the buttons for images and areas.
     */
    renderButtons() {
        const fill = (selector, names, current, action) => {
            const box = this.root.querySelector(selector);
            const state = JSON.stringify(names);
            if (box.dataset.state !== state) {
                box.dataset.state = state;
                box.replaceChildren(...names.map((name, index) => {
                    const button = make('button', {'type': 'button', 'class': 'btn btn-secondary btn-sm'}, name);
                    button.addEventListener('click', () => action(index));
                    return button;
                }));
            }
            [...box.children].forEach((button, index) => button.setAttribute('aria-pressed', index === current));
        };
        const layers = this.layers.length > 1 ? this.layers.map((layer) => layer.label ?? layer.layer_id ?? '–') : [];
        fill('[data-qtubio-layers]', layers, this.layer, (index) => {
            this.layer = index;
            this.render();
        });
        const areas = this.isPathway ? [] : this.entities.map((entity, index) => `${index + 1}. ${this.nameOf(entity)}`);
        fill('[data-qtubio-areas]', areas, this.current, (index) => this.choose(index));
        this.root.querySelector('[data-qtubio-tools]').hidden = this.isPathway;
    }

    /**
     * The name of an area or a node.
     *
     * @param {Object} entity Area or node.
     * @returns {string}
     */
    nameOf(entity) {
        return entity.label || text('editor:unnamed');
    }

    /**
     * Draw the outline of an area.
     *
     * @param {Object} entity Area.
     */
    drawArea(entity) {
        const group = draw(this.stage.svg, 'g', {'class': 'qtubio-area'});
        const line = {'vector-effect': 'non-scaling-stroke'};
        if (entity.coords) {
            draw(group, 'polygon', {...line, points: listOf(entity.coords).map((corner) => listOf(corner).join(',')).join(' ')});
        } else if (Number.isFinite(entity.x) && Number.isFinite(entity.y)) {
            draw(group, 'circle', {...line, cx: entity.x, cy: entity.y, r: entity.tolerance || 1});
        }
    }

    /**
     * Draw a connection.
     *
     * @param {Object} relation Connection.
     */
    drawRelation(relation) {
        const [from, to] = [relation?.from, relation?.to].map((id) => this.entities.find((entity) => entity.id === id));
        if (!from || !to || from === to) {
            return;
        }
        const [dx, dy] = [to.x - from.x, to.y - from.y];
        const length = Math.hypot(dx, dy) || 1;
        // Where the line leaves the box of the second node.
        const halfWidth = this.scale * textWidth(shorten(this.nameOf(to))) / 2;
        const inside = Math.min(halfWidth / Math.abs(dx || 0.01), this.scale * NODE_HEIGHT / 2 / Math.abs(dy || 0.01), 1) * length;
        const turn = Math.atan2(dy, dx) * 180 / Math.PI;
        draw(this.stage.svg, 'line', {'class': 'qtubio-line', 'x1': from.x, 'y1': from.y, 'x2': to.x, 'y2': to.y});
        const end = draw(this.stage.svg, 'g', {
            transform: `translate(${from.x} ${from.y}) rotate(${turn}) translate(${length - inside} 0) scale(${this.scale})`,
        });
        if (relation.interaction === 'inhibits') {
            draw(end, 'line', {'class': 'qtubio-site', 'x1': -4, 'y1': -9, 'x2': -4, 'y2': 9});
        } else {
            draw(end, 'polygon', {'class': 'qtubio-arrow', 'points': '0,0 -12,-6 -12,6'});
        }
    }

    /**
     * Handles of the nodes.
     *
     * @returns {Object[]}
     */
    nodeHandles() {
        return this.entities.map((entity) => {
            const name = this.nameOf(entity);
            const width = textWidth(shorten(name));
            // A new node has no position yet.
            const [x, y] = [entity.x ?? this.size[0] / 2, entity.y ?? this.size[1] / 2];
            return {
                x,
                y,
                name: () => text('editor:node', {name, x, y}),
                move: (left, top) => Object.assign(entity, {x: left, y: top}),
                draw: (element) => {
                    draw(element, 'rect', {
                        'class': 'qtubio-shape',
                        'x': -width / 2,
                        'y': -NODE_HEIGHT / 2,
                        width,
                        'height': NODE_HEIGHT,
                        'rx': 6,
                    });
                    draw(element, 'text', {}, shorten(name));
                },
            };
        });
    }

    /**
     * Handles of an area.
     *
     * @param {Object|undefined} entity Area.
     * @returns {Object[]}
     */
    areaHandles(entity) {
        if (!entity || !this.isShown(entity)) {
            return [];
        }
        const name = this.nameOf(entity);
        const point = (element) => draw(element, 'circle', {'class': 'qtubio-shape', 'r': 7});
        if (entity.coords) {
            return listOf(entity.coords).filter(Array.isArray).map((corner, index) => ({
                x: corner[0],
                y: corner[1],
                name: () => text('editor:corner', {number: index + 1, name, x: corner[0], y: corner[1]}),
                move: (x, y) => corner.splice(0, 2, x, y),
                remove: () => entity.coords.splice(entity.coords.indexOf(corner), 1),
                draw: point,
            }));
        }
        if (!Number.isFinite(entity.x) || !Number.isFinite(entity.y)) {
            return [];
        }
        const radius = entity.tolerance || 1;
        return [
            {
                x: entity.x,
                y: entity.y,
                name: () => text('editor:centre', {name, x: entity.x, y: entity.y}),
                move: (x, y) => Object.assign(entity, {x, y}),
                draw: point,
            },
            {
                x: entity.x + radius,
                y: entity.y,
                name: () => text('editor:radius', {name, radius}),
                move: (x, y) => {
                    entity.tolerance = Math.max(1, Math.round(Math.hypot(x - entity.x, y - entity.y)));
                },
                draw: (element) => draw(element, 'rect', {'class': 'qtubio-shape', 'x': -6, 'y': -6, 'width': 12, 'height': 12}),
            },
        ];
    }

    /**
     * Move a handle.
     *
     * @param {number} index Index of the handle.
     * @param {number} x Distance from the left.
     * @param {number} y Distance from the top.
     */
    move(index, x, y) {
        const [width, height] = this.size;
        this.handles[index].move(Math.round(Math.max(0, Math.min(x, width))), Math.round(Math.max(0, Math.min(y, height))));
        this.render(index);
    }

    /**
     * Follow the pointer with the handle that was pressed.
     *
     * @param {PointerEvent} event Event.
     */
    handleDrag(event) {
        if (this.drag === null || this.drag === undefined) {
            return;
        }
        if (!this.moved) {
            // Without a movement, it is a click, which goes to the handle and not to the drawing.
            if (Math.abs(event.movementX) + Math.abs(event.movementY) === 0) {
                return;
            }
            this.stage.svg.setPointerCapture(event.pointerId);
            this.moved = true;
        }
        const point = this.stage.pointOf(event);
        this.move(this.drag, point.x, point.y);
    }

    /**
     * Finish dragging.
     */
    endDrag() {
        const {drag} = this;
        this.drag = null;
        if (this.moved && drag !== null) {
            this.finish(drag);
        }
    }

    /**
     * Report a change of a handle.
     *
     * @param {number} index Index of the handle.
     */
    finish(index) {
        if (this.handles[index]) {
            this.stage.announce(this.handles[index].name());
        }
        this.onChange();
    }

    /**
     * Handle a key on a handle.
     *
     * @param {number} index Index of the handle.
     * @param {string} key Key.
     * @param {boolean} shift Whether Shift is held.
     * @returns {boolean} Whether the key was used.
     */
    handleKey(index, key, shift) {
        const handle = this.handles[index];
        if ((key === 'Delete' || key === 'Backspace') && handle.remove) {
            handle.remove();
            this.render(index);
            this.stage.announce(text('editor:cornerremoved'));
            this.onChange();
            return true;
        }
        const direction = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1]}[key];
        if (!direction) {
            return false;
        }
        const step = Math.max(1, (shift ? SMALL_STEP : STEP) * this.scale);
        this.move(index, handle.x + direction[0] * step, handle.y + direction[1] * step);
        this.finish(index);
        return true;
    }

    /**
     * Handle a click next to the handles.
     *
     * @param {MouseEvent} event Event.
     */
    handleClick(event) {
        if (this.moved || this.isPathway || this.stage.find(event.target)) {
            this.moved = false;
            return;
        }
        const {x, y} = this.stage.pointOf(event);
        this.addPoint(Math.round(x), Math.round(y));
    }

    /**
     * Add a corner to the current area, or move its circle.
     *
     * @param {number} x Distance from the left.
     * @param {number} y Distance from the top.
     */
    addPoint(x, y) {
        const entity = this.entities[this.current];
        if (!entity) {
            this.stage.announce(text('editor:chooseentry'));
            return;
        }
        if (this.layers.length > 1) {
            Object.assign(entity, {'z_layer': this.layers[this.layer].layer_id});
        }
        let index = 0;
        if (Number.isFinite(entity.tolerance) && !entity.coords) {
            Object.assign(entity, {x, y});
        } else {
            entity.coords = listOf(entity.coords).filter(Array.isArray);
            index = this.placeOf([x, y], entity.coords);
            entity.coords.splice(index, 0, [x, y]);
        }
        this.render(index);
        this.finish(index);
    }

    /**
     * Where a new corner belongs: on the nearest side.
     *
     * @param {number[]} point New corner.
     * @param {number[][]} corners Corners.
     * @returns {number} Index of the new corner.
     */
    placeOf(point, corners) {
        if (corners.length < 3) {
            return corners.length;
        }
        const distances = corners.map((corner, index) => distanceToSide(point, corner, corners[(index + 1) % corners.length]));
        return distances.indexOf(Math.min(...distances)) + 1;
    }

    /**
     * Add a corner without pointing at the image: in the middle of the longest side.
     */
    addCorner() {
        const corners = listOf(this.entities[this.current]?.coords).filter(Array.isArray);
        const [width, height] = this.size;
        if (corners.length < 3) {
            const offset = [[-0.1, -0.1], [0.1, -0.1], [0, 0.1]][corners.length];
            this.addPoint(Math.round(width * (0.5 + offset[0])), Math.round(height * (0.5 + offset[1])));
            return;
        }
        const next = (index) => corners[(index + 1) % corners.length];
        const lengths = corners.map((corner, index) => Math.hypot(next(index)[0] - corner[0], next(index)[1] - corner[1]));
        const longest = lengths.indexOf(Math.max(...lengths));
        this.addPoint(...[0, 1].map((axis) => Math.round((corners[longest][axis] + next(longest)[axis]) / 2)));
    }

    /**
     * Change the shape of the current area.
     *
     * @param {string} shape "polygon" or "circle".
     */
    setShape(shape) {
        const entity = this.entities[this.current];
        if (!entity) {
            this.stage.announce(text('editor:chooseentry'));
            return;
        }
        const corners = listOf(entity.coords).filter(Array.isArray);
        const isCircle = !entity.coords && Number.isFinite(entity.x);
        if (shape === 'circle' && !isCircle) {
            const middle = (axis) => corners.reduce((sum, corner) => sum + corner[axis], 0) / corners.length;
            const [x, y] = corners.length ? [middle(0), middle(1)] : this.size.map((side) => side / 2);
            delete entity.coords;
            Object.assign(entity, {x: Math.round(x), y: Math.round(y), tolerance: Math.round(RADIUS * this.scale)});
        } else if (shape === 'polygon' && isCircle) {
            const {x, y, tolerance} = entity;
            entity.coords = [...Array(8).keys()].map((index) => [
                Math.max(0, Math.round(x + tolerance * Math.cos(index * Math.PI / 4))),
                Math.max(0, Math.round(y + tolerance * Math.sin(index * Math.PI / 4))),
            ]);
            ['x', 'y', 'tolerance'].forEach((key) => delete entity[key]);
        }
        this.render(0);
        this.finish(0);
    }
}
