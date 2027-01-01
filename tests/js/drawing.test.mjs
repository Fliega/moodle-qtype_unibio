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
 * Drawings of all kinds of tasks: fields, pointer and keyboard.
 *
 * @module     qtype_unibio/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {choose, key, type} from './kit/moodle.mjs';
import {attempt, attempts, TASKS} from './unibio.mjs';

test('each kind of task draws itself without an answer, and hides what is only for pages without a script', async() => {
    for (const task of Object.keys(TASKS)) {
        const {root, all, answer} = await attempt(task);
        assert.equal(answer(), null, task);
        assert.ok(all('[data-qtubio-workspace]').every((one) => !one.hidden), task);
        assert.ok(all('[data-qtubio-fallback]').every((one) => one.hidden), task);
        // A tree starts empty, and the tests of a case are a list.
        assert.ok(['clinical', 'tree'].includes(task) || root.querySelectorAll('.qtubio-item').length > 0, task);
    }
});

test('a page for reading has no editable drawing and keeps no answer', async() => {
    for (const task of Object.keys(TASKS)) {
        const {root, all} = await attempt(task, {readonly: true, change: (data) => {
            data.fields?.forEach((field) => {
                field.value = '12';
            });
        }});
        assert.ok(root.querySelector('[data-qtubio-answer]') === null, task);
        all('.qtubio-item').forEach((item) => assert.equal(item.getAttribute('role'), 'img', task));
        const before = all('[data-qtubio-field]').map((field) => field.value);
        all('.qtubio-item').forEach((item) => ['Enter', 'Delete', 'ArrowUp', 'a'].forEach((name) => key(item, name)));
        assert.deepEqual(all('[data-qtubio-field]').map((field) => field.value), before, task);
    }
});

test('the bands of a gel: typed, clicked, moved with keys and removed', async() => {
    const gel = await attempt('gel');
    choose(gel.field('n2'), '250, 75; 75 900');
    assert.deepEqual(gel.items().filter((label) => label.startsWith('Lane 2')).length, 3, 'The band 75 counts once, 900 is not on the gel');
    const lane = gel.item('Lane 2: EcoRI');
    gel.click(lane, 200, 60 + 120);
    assert.equal(gel.field('n2').value, '75, 120, 250');
    assert.match(gel.says(), /120/);
    key(document.activeElement, 'ArrowDown', {shiftKey: true});
    assert.equal(gel.field('n2').value, '75, 121, 250');
    key(document.activeElement, 'ArrowUp');
    key(document.activeElement, 'Delete');
    assert.deepEqual(gel.answer(), {n2: '75, 250'});
});

test('a measured position with decimals is one band, and the other bands of the lane stay', async() => {
    const gel = await attempt('gel');
    choose(gel.field('n2'), '75, 175.5');
    const bands = gel.items().filter((label) => label.startsWith('Lane 2')).slice(1);
    assert.equal(bands.length, 2);
    assert.match(bands[1], /176/);
    choose(gel.field('n2'), 'about 75');
    assert.equal(gel.items().filter((label) => label.startsWith('Lane 2')).length, 1);
});

test('a pathway: click, change of the kind, keys and the list below', async() => {
    const pathway = await attempt('pathway');
    pathway.click(pathway.item('4: Renin'));
    pathway.click(pathway.item('2: Angiotensin II'));
    assert.deepEqual(pathway.answer(), {list: '4 -> 2'});
    pathway.button('Inhibition')?.click();
    key(pathway.item('1: Aldosterone'), 'Enter');
    key(pathway.item('1: Aldosterone'), 'Escape');
    assert.equal(pathway.field('list').value, '4 -> 2');
    key(pathway.item('Renin activates'), 'p');
    assert.equal(pathway.field('list').value, '4 -| 2');
    choose(pathway.field('list'), '4 → 2\n2⊣1\n3 -> 3\n9 -> 1\nnonsense');
    assert.equal(pathway.all('.qtubio-edge').filter((one) => one.localName === 'path').length, 2);
    key(pathway.item('Renin activates'), 'Delete');
    assert.equal(pathway.field('list').value, '2 -| 1');
});

test('a tree grows from tiles, groups are joined, and a trait follows its branch', async() => {
    const tree = await attempt('tree');
    ['Homo sapiens', 'Pan troglodytes', 'Gorilla gorilla'].forEach((name) => tree.button(name).click());
    assert.equal(tree.field('newick').value, '(1,2,4)');
    tree.click(tree.item('Homo sapiens'));
    tree.click(tree.item('Pan troglodytes'));
    assert.equal(tree.field('newick').value, '(1,(2,4))');
    tree.button('Upright walking').click();
    tree.click(tree.item('Homo sapiens'));
    assert.deepEqual(tree.answer(), {newick: '(1,(2,4))', t3: '2'});
    key(tree.item('Homo sapiens'), 'Delete');
    assert.equal(tree.field('newick').value, '(1,4)');
    type(tree.field('newick'), '((1,2),(3');
    choose(tree.field('newick'), '((1,2),(3');
    assert.ok(tree.item('Macaca mulatta'));
});

test('a strand: letters, tiles, removing in the middle and a whole text', async() => {
    const gene = await attempt('gene');
    type(gene.field('mrna_strand'), 'aug-ccg');
    assert.ok(gene.item('mRNA (5′ to 3′), position 6 of 18: G'));
    const cell = gene.item('mRNA (5′ to 3′), position 2 of 18');
    cell.focus();
    key(cell, 'c');
    assert.equal(gene.field('mrna_strand').value, 'ACGCCG');
    key(gene.item('mRNA (5′ to 3′), position 1 of 18'), 'Delete');
    assert.equal(gene.answer().mrna_strand, 'CGCCG');
    type(gene.field('polypeptide_chain'), 'met ala *');
    assert.ok(gene.item('Amino acids, position 3 of 4: STOP'));
});

test('a strand never grows beyond what the field can hold', async() => {
    const gene = await attempt('gene');
    type(gene.field('mrna_strand'), 'A'.repeat(2000));
    const cells = gene.all('.qtubio-item').filter((one) => one.getAttribute('aria-label').startsWith('mRNA'));
    key(cells.at(-1), 'G');
    assert.equal(gene.field('mrna_strand').value.length, 2000);
});

test('a plasmid: a letter chooses the label, a given region stays', async() => {
    const plasmid = await attempt('plasmid');
    const region = plasmid.item('Region 1');
    key(region, 'e');
    key(region, 'Delete');
    key(region, 'Enter');
    assert.deepEqual(plasmid.answer(), {r1: 'AmpR'});
    const given = plasmid.item('Region 4');
    key(given, 'Enter');
    assert.match(given.getAttribute('aria-label'), /lacZ/);
    assert.deepEqual(plasmid.answer(), {r1: 'AmpR'});
});

test('numbers in a diagram: keys start in the middle, and the fit appears with both numbers', async() => {
    const diagram = await attempt('kinetics');
    const box = diagram.item('No inhibitor: Vmax');
    key(box, 'ArrowUp');
    const first = Number(diagram.field('c1vmax').value);
    assert.ok(first > 0);
    key(box, 'ArrowUp', {shiftKey: true});
    assert.ok(Number(diagram.field('c1vmax').value) > first);
    choose(diagram.field('c1km'), '2');
    assert.deepEqual(Object.keys(diagram.answer()), ['c1vmax', 'c1km']);
    key(box, 'Delete');
    assert.deepEqual(diagram.answer(), {c1km: '2'});
});

test('labels on two images: pointer, keys at the border, and the other image', async() => {
    const images = await attempt('anatomy');
    const tile = images.button('Glomerulus');
    images.click(tile, 0, 0);
    images.click(images.svg, 120, 80);
    assert.deepEqual(images.answer(), {l2: '1: 120, 80'});
    for (let press = 0; press < 30; press++) {
        key(images.item('Glomerulus'), 'ArrowLeft');
    }
    assert.match(images.field('l2').value, /^1: 0, 80$/);
    images.button('Glass 2').click();
    assert.equal(images.item('Glomerulus').parentNode.getAttribute('display'), 'none');
    choose(images.field('l1'), '2: 400, 300');
    assert.notEqual(images.item('Bowman').parentNode.getAttribute('display'), 'none');
});

test('several questions on a page do not touch each other', async() => {
    const [first, second, gel] = await attempts({a: ['tree'], b: ['tree'], c: ['gel']});
    first.button('Homo sapiens').click();
    gel.click(gel.item('Lane 3'), 300, 100);
    assert.deepEqual(first.answer(), {newick: '2'});
    assert.equal(second.answer(), null);
    assert.deepEqual(Object.keys(gel.answer()), ['n3']);
    assert.equal(new Set([...document.querySelectorAll('[id]')].map((one) => one.id)).size, document.querySelectorAll('[id]').length);
});

test('names with signs of HTML are shown as text', async() => {
    const name = '<img src=x onerror=alert(1)> A & B';
    const pathway = await attempt('pathway', {change: (data) => {
        data.nodes[0].label = data.view.nodes[0].label = name;
    }});
    assert.ok(pathway.item(`1: ${name}`));
    pathway.click(pathway.item(`1: ${name}`));
    assert.ok(pathway.says().includes(name));
    assert.ok(pathway.root.querySelector('img') === null);
});
