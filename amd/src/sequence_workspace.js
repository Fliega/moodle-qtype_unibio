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
 * Draws the template strand with the strands and chains of the student below it.
 *
 * @module     qtype_unibio/sequence_workspace
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Stage, draw, following, text} from 'qtype_unibio/stage';

/** Size of a base in units of the drawing. An amino acid is two bases wide. */
const CELL = 24;

/** Bases in a row. */
const COLUMNS = 30;

/** Room for the names of the rows on the left. */
const LEFT = 64;

/** Space between blocks, which has the position numbers. */
const GAP = 24;

/** Longest text of a field. */
const MAX_LENGTH = 2000;

/**
 * Read bases the way the server does.
 *
 * @param {string} value Text.
 * @returns {string[]}
 */
const readBases = (value) => [...value.replace(/[^a-z]+/gi, '').toUpperCase()];

/**
 * Read amino acids the way the server does. Words that are no amino acids stay as they are.
 *
 * @param {string} value Text.
 * @returns {string[]}
 */
const readResidues = (value) => value.split(/[^a-z*]+/i).filter((word) => word !== '').map((word) => {
    if (['stop', 'ter', '*'].includes(word.toLowerCase())) {
        return 'STOP';
    }
    return word.length === 3 ? word[0].toUpperCase() + word.slice(1).toLowerCase() : word;
});

/**
 * One strand or chain in the drawing.
 */
class Track {
    /**
     * Create a track.
     *
     * @param {Workspace} workspace Workspace.
     * @param {Object} step Step from the server, or name and sequence of the template.
     * @param {HTMLInputElement|null} field Field with the answer; null for the template.
     */
    constructor(workspace, step, field) {
        this.workspace = workspace;
        this.name = step.name;
        this.id = step.id;
        this.caption = step.caption;
        this.tiles = step.tiles ?? [];
        this.field = field;
        this.isStrand = step.kind !== 'polypeptide';
        this.editable = field !== null && !field.readOnly;
        this.sequence = step.sequence ?? this.read();
        this.group = workspace.stage.addGroup(step.name, this.editable ? (index, key) => this.handleKey(index, key) : null);
        this.refresh();
        this.group.select(field ? this.sequence.length : 0);
    }

    /**
     * Read the field.
     *
     * @returns {string[]}
     */
    read() {
        return this.isStrand ? readBases(this.field.value) : readResidues(this.field.value);
    }

    /**
     * Number of cells: strands are as long as the template, and there is always a free cell to write in.
     *
     * @returns {number}
     */
    countCells() {
        const needed = this.sequence.length + (this.editable ? 1 : 0);
        return this.isStrand ? Math.max(needed, this.workspace.templateLength) : needed;
    }

    /**
     * Bring the cells in line with the sequence.
     */
    refresh() {
        const count = this.countCells();
        const width = this.isStrand ? CELL : 2 * CELL;
        while (this.group.items.length > count) {
            this.group.removeLast();
        }
        while (this.group.items.length < count) {
            const {element} = this.group.add(this.editable);
            draw(element, 'rect', {'class': 'qtubio-shape', 'x': 1, 'y': 1, 'width': width - 2, 'height': CELL - 2, 'rx': 3});
            draw(element, 'text', {x: width / 2, y: CELL / 2});
        }
        this.group.items.forEach(({element}, index) => {
            const value = this.sequence[index] ?? '';
            element.lastChild.textContent = value.slice(0, 4);
            element.classList.toggle('qtubio-empty', value === '');
            element.setAttribute('aria-label', text('cell', {
                track: this.name,
                position: index + 1,
                count,
                value: value || text('cellempty'),
            }));
        });
    }

    /**
     * Take over what was typed into the field.
     */
    readField() {
        this.sequence = this.read();
        this.refresh();
        this.group.select(this.sequence.length);
        this.workspace.layout();
    }

    /**
     * Write the sequence into the field and go to a cell.
     *
     * @param {number} index Index of the cell.
     */
    save(index) {
        const focus = this.group.hasFocus();
        this.field.value = this.sequence.join(this.isStrand ? '' : '-');
        this.refresh();
        this.workspace.layout();
        this.group.select(index, focus);
        this.workspace.notify(this.field);
    }

    /**
     * Write into a cell. A cell after the first free one stands for the first free one, because a sequence has no gaps.
     *
     * @param {number} index Index of the cell.
     * @param {string} value Base or amino acid.
     * @param {boolean} advance Whether to go to the next cell.
     */
    put(index, value, advance) {
        const position = Math.min(index, this.sequence.length);
        const sequence = [...this.sequence];
        sequence[position] = value;
        if (sequence.join(this.isStrand ? '' : '-').length > MAX_LENGTH) {
            return;
        }
        this.sequence = sequence;
        this.save(position + (advance ? 1 : 0));
        this.workspace.stage.announce(text('cellplaced', {value, position: position + 1}));
    }

    /**
     * Remove the entry of a cell. Those after it move up.
     *
     * @param {number} index Index of the cell; nothing happens if it is empty.
     */
    remove(index) {
        const [value] = index < 0 ? [] : this.sequence.splice(index, 1);
        if (value === undefined) {
            return;
        }
        this.save(index);
        this.workspace.stage.announce(text('cellremoved', {value, position: index + 1}));
    }

    /**
     * Remove the entry before the selected cell.
     *
     * @param {number} index Index of the selected cell.
     */
    removeBefore(index) {
        this.remove(Math.min(index, this.sequence.length) - 1);
    }

    /**
     * Handle a key on a cell.
     *
     * @param {number} index Index of the cell.
     * @param {string} key Key.
     * @returns {boolean} Whether the key was used.
     */
    handleKey(index, key) {
        if (key === 'Enter' || key === ' ') {
            this.put(index, following(this.tiles, this.sequence[index]), false);
        } else if (key === 'Backspace') {
            this.removeBefore(index);
        } else if (key === 'Delete') {
            this.remove(index);
        } else {
            // A base is one letter. Several amino acids can start with the same letter, so the cell stays selected.
            const choices = this.tiles.filter((tile) => key.length === 1 && tile[0] === key.toUpperCase());
            if (!choices.length) {
                return false;
            }
            this.put(index, following(choices, this.sequence[index]), this.isStrand);
        }
        return true;
    }
}

/**
 * All tracks of a question.
 */
class Workspace {
    /**
     * Draw a task.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {Object} view Task from the server.
     */
    constructor(root, view) {
        this.stage = new Stage(root, LEFT + COLUMNS * CELL + CELL, true);
        this.decoration = draw(this.stage.svg, 'g', {'class': 'qtubio-decoration', 'aria-hidden': 'true'});
        this.templateLength = view.template.length;
        this.template = new Track(this, {...view.templatetrack, sequence: [...view.template]}, null);
        this.tracks = view.steps.map((step) => new Track(
            this,
            step,
            root.querySelector(`[data-qtubio-field="${step.id}"]`)
        ));
        this.notifying = false;
        this.tracks.filter((track) => track.editable).forEach((track) => this.connect(root, track));
        this.layout();
    }

    /**
     * Connect a track with its field and its tiles.
     *
     * @param {HTMLElement} root Wrapper of the task.
     * @param {Track} track Track.
     */
    connect(root, track) {
        track.field.addEventListener('input', () => {
            if (!this.notifying) {
                track.readField();
            }
        });
        const tiles = root.querySelector(`[data-qtubio-tiles="${track.id}"]`);
        tiles.addEventListener('click', (event) => {
            const button = event.target.closest('button');
            if (button?.dataset.qtubioTile) {
                track.put(track.group.current, button.dataset.qtubioTile, true);
            } else if (button) {
                track.removeBefore(track.group.current);
            }
        });
    }

    /**
     * Tell the page that a field has changed.
     *
     * @param {HTMLInputElement} field Field.
     */
    notify(field) {
        this.notifying = true;
        field.dispatchEvent(new Event('input', {bubbles: true}));
        field.dispatchEvent(new Event('change', {bubbles: true}));
        this.notifying = false;
    }

    /**
     * Put all cells in their places: strands below the template, base below base, then the chains.
     */
    layout() {
        const strands = [this.template, ...this.tracks.filter((track) => track.isStrand)];
        const chains = this.tracks.filter((track) => !track.isStrand);
        this.decoration.replaceChildren();
        let y = this.layoutBlock(strands, COLUMNS, CELL, 0);
        chains.forEach((chain) => {
            y = this.layoutBlock([chain], COLUMNS / 2, 2 * CELL, y);
        });
        this.stage.setHeight(y + 4);
    }

    /**
     * Place tracks of the same kind, with as many rows as the longest one needs.
     *
     * @param {Track[]} tracks Tracks.
     * @param {number} columns Cells in a row.
     * @param {number} width Width of a cell.
     * @param {number} top Upper edge.
     * @returns {number} Lower edge.
     */
    layoutBlock(tracks, columns, width, top) {
        const rowHeight = GAP + tracks.length * CELL;
        const longest = Math.max(...tracks.map((track) => track.group.items.length));
        const rows = Math.ceil(longest / columns);
        for (let row = 0; row < rows; row++) {
            for (let column = 0; column < columns; column++) {
                const number = row * columns + column + 1;
                if (number <= longest && (column === 0 || number % 10 === 0)) {
                    draw(this.decoration, 'text', {x: LEFT + (column + 0.5) * width, y: top + row * rowHeight + 14}, number);
                }
            }
        }
        tracks.forEach((track, line) => {
            track.group.items.forEach((item, index) => {
                item.x = LEFT + (index % columns) * width;
                item.y = top + Math.floor(index / columns) * rowHeight + GAP + line * CELL;
                item.element.setAttribute('transform', `translate(${item.x} ${item.y})`);
            });
            if (track.group.items.length) {
                const caption = {x: LEFT / 2, y: top + GAP + (line + 0.5) * CELL};
                draw(this.decoration, 'text', caption, track.caption);
            }
        });
        return top + rows * rowHeight;
    }
}

/**
 * Draw a task.
 *
 * @param {HTMLElement} root Wrapper of the task.
 * @param {Object} view Task from the server.
 */
export const start = (root, view) => {
    new Workspace(root, view);
};
