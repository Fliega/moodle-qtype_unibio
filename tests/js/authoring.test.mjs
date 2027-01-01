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
 * The editor of the form.
 *
 * @module     qtype_unibio/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {choose, seen, server, settle, type} from './kit/moodle.mjs';
import {dialogue, editor} from './unibio.mjs';

const PREVIEW = 'qtype_unibio_preview_task';
const TEMPLATE = 'qtype_unibio_use_template';
const SCHEMA = {
    kinetics: {images: false, rules: [], fields: [
        {key: 'concentrations', type: 'numbers', label: 'Concentrations'},
        {key: 'tolerance', type: 'number', label: 'Tolerance'},
    ]},
    gel: {images: false, rules: [], fields: [{key: 'expected_bands_bp', type: 'numbers', label: 'Bands'}]},
    tree: {images: false, rules: [], fields: [{key: 'newick_source', type: 'tree', label: 'Tree'}]},
};
const GOOD = {problems: [], html: '', images: []};
const open = (definition) => editor(definition, SCHEMA);

test('concentrations with a decimal comma stay the numbers that were typed', async() => {
    const form = await open({mode: 'kinetics', concentrations: [1, 2]});
    assert.equal(form.field('concentrations').value, '1 2');
    for (const [typed, numbers] of [
        ['0,5 1 2,5 16', [0.5, 1, 2.5, 16]],
        ['0,5; 1; 2,5; 16', [0.5, 1, 2.5, 16]],
        ['1, 2, 5, 10', [1, 2, 5, 10]],
        ['1,2,5,10', [1, 2, 5, 10]],
        ['0.5, 1, 2.5', [0.5, 1, 2.5]],
        ['0.5 one', [0.5, 'one']],
    ]) {
        type(form.field('concentrations'), typed);
        assert.deepEqual(form.saved().concentrations, numbers, typed);
    }
});

test('a comma between whole numbers still separates the bands of a gel', async() => {
    const form = await open({mode: 'gel'});
    type(form.field('expected_bands_bp'), '4000,2000 500');
    assert.deepEqual(form.saved().expected_bands_bp, [4000, 2000, 500]);
});

test('another kind of task: no answer, no and yes', async() => {
    const form = await open({mode: 'gel', expected_bands_bp: [500]});
    const modes = form.root.querySelector('[data-qtubio-modes]');
    for (const leave of [() => dialogue().hide(), () => dialogue().press('cancel')]) {
        choose(modes, 'kinetics');
        await settle();
        leave();
        await settle();
        assert.equal(modes.value, 'gel');
        assert.deepEqual(form.saved(), {mode: 'gel', expected_bands_bp: [500]});
    }
    choose(modes, 'kinetics');
    await settle();
    dialogue().press('save');
    await settle();
    assert.deepEqual(form.saved(), {mode: 'kinetics'});
});

test('an example that cannot be loaded leaves the task, and says why in plain words', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout']});
    const form = await open({mode: 'gel', expected_bands_bp: [500]});
    for (const state of ['refused', 'down', 'garbage', 'hanging']) {
        server.state = state;
        form.root.querySelector('[data-qtubio-template]').click();
        await settle();
        dialogue().press('save');
        for (let second = 0; second < 61; second++) {
            t.mock.timers.tick(1000);
            await settle(2);
        }
        assert.equal(seen.alerts.pop()?.title, 'No connection', state);
        assert.deepEqual(form.saved(), {mode: 'gel', expected_bands_bp: [500]});
    }
    server.state = 'ok';
    server.answers({[TEMPLATE]: {definition: '{"mode": "gel", "expected_bands_bp": [100]}'}});
    form.root.querySelector('[data-qtubio-template]').click();
    await settle();
    dialogue().press('save');
    await settle();
    assert.deepEqual(form.saved().expected_bands_bp, [100]);
    assert.equal(form.name(), 'Digest A & B');
});

test('only the preview of the last change is shown', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout']});
    const form = await open({mode: 'gel'});
    const waiting = [];
    server.answers({[PREVIEW]: () => new Promise((resolve) => {
        waiting.push(resolve);
    })});
    type(form.field('expected_bands_bp'), '500');
    t.mock.timers.tick(3000);
    await settle();
    type(form.field('expected_bands_bp'), '600');
    t.mock.timers.tick(3000);
    await settle();
    const [older, newer] = waiting.slice(-2);
    newer({...GOOD, problems: ['newer <b>']});
    await settle();
    older({...GOOD, problems: ['older']});
    await settle();
    assert.match(form.status(), /newer <b>/);
});

test('a preview without a server says so and the next change tries again', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout']});
    const form = await open({mode: 'gel'});
    server.state = 'down';
    type(form.field('expected_bands_bp'), '500');
    t.mock.timers.tick(3000);
    await settle();
    assert.match(form.status(), /could not be loaded/);
    server.state = 'ok';
    type(form.field('expected_bands_bp'), '600');
    t.mock.timers.tick(3000);
    await settle();
    assert.doesNotMatch(form.status(), /could not be loaded/);
});

test('JSON that is broken can be corrected by hand without losing it', async() => {
    const form = await open({mode: 'gel'});
    const field = document.querySelector('[name="definition"]');
    const toggle = form.root.querySelector('[data-qtubio-toggle]');
    toggle.click();
    assert.equal(field.closest('.fitem').hidden, false);
    field.value = '{"mode": "gel", ';
    toggle.click();
    assert.equal(field.value, '{"mode": "gel", ');
    assert.equal(form.root.querySelector('[data-qtubio-message]').hidden, false);
    field.value = '{"mode": "gel", "expected_bands_bp": [5]}';
    toggle.click();
    assert.equal(form.field('expected_bands_bp').value, '5');
});
