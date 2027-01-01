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
 * Answers on their way: orders in a clinical case, unsent answers and the log.
 *
 * @module     qtype_unibio/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {load, refusal, seen, send, server, settle, type} from './kit/moodle.mjs';
import {attempt, attempts, browser, dialogue, hide} from './unibio.mjs';

const ORDER = 'qtype_unibio_order_result';
const LOG = 'qtype_unibio_log_actions';
const RESULT = {text: 'p<0.05, <b>A & B</b>', imageurl: '', imagealt: ''};
const ordered = (one) => one.button('Order Chest X-ray');
const passes = async(t, seconds) => {
    for (let second = 0; second < seconds; second++) {
        t.mock.timers.tick(1000);
        await settle(3);
    }
};

test('a result takes the place of its button, as text, and the quiz hears of it', async() => {
    const patient = await attempt('clinical');
    server.answers({[ORDER]: RESULT});
    let changes = 0;
    patient.field('ordered').addEventListener('change', () => changes++);
    ordered(patient).click();
    ordered(patient).click();
    await settle();
    assert.deepEqual(server.named(ORDER).map(({args}) => args), [{usageid: '7', slot: '1', test: 'a1'}]);
    assert.ok(patient.root.textContent.includes(RESULT.text));
    assert.equal(ordered(patient), undefined);
    assert.equal(changes, 1);
    assert.deepEqual(patient.answer(), {ordered: 'a1'});
    assert.ok(document.activeElement.matches('[data-qtubio-result]'));
});

test('no, Escape and the cross all leave the test to be ordered later', async() => {
    const patient = await attempt('clinical');
    server.answers({[ORDER]: RESULT});
    const button = patient.button('Order HIV ELISA');
    for (const leave of ['cancel', null]) {
        button.click();
        await settle();
        assert.equal(button.disabled, true);
        if (leave) {
            dialogue().press(leave);
        } else {
            dialogue().hide();
        }
        await settle();
        assert.equal(button.disabled, false, leave ?? 'closed');
        assert.ok(document.activeElement === button);
    }
    assert.equal(server.requests.length, 0);
    button.click();
    await settle();
    dialogue().press('save');
    await settle();
    assert.equal(server.named(ORDER).length, 1);
});

test('without a server, an order gives a plain message and can be repeated', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout']});
    const patient = await attempt('clinical');
    for (const state of ['refused', 'down', 'garbage', 'hanging']) {
        server.state = state;
        ordered(patient).click();
        await passes(t, 61);
        const {title, message} = seen.alerts.pop() ?? {};
        assert.deepEqual([title, message], ['No connection', 'No answer came from the server. Check your connection and try again.'], state);
        assert.equal(ordered(patient).disabled, false, state);
    }
    assert.equal(seen.exceptions.length, 0);
    assert.equal(seen.pending.length, 0);
});

test('what Moodle itself says about an order is shown', async() => {
    const patient = await attempt('clinical');
    server.state = 'loggedout';
    ordered(patient).click();
    await settle();
    server.state = 'ok';
    server.answers({[ORDER]: refusal('error:orderclosed', 'Tests can no longer be ordered here.')});
    ordered(patient).click();
    await settle();
    assert.deepEqual(seen.exceptions.map(({errorcode}) => errorcode), ['servicerequireslogin', 'error:orderclosed']);
    assert.equal(ordered(patient).disabled, false);
    assert.equal(seen.signin.length, 0);
});

test('an answer that was not sent comes back after the page is opened again', async() => {
    const own = browser();
    const first = await attempt('gene', {attempt: {}}, own);
    type(first.field('mrna_strand'), 'augccg');
    await settle();
    const again = await attempt('gene', {attempt: {}}, own);
    assert.equal(again.field('mrna_strand').value, 'augccg');
    assert.deepEqual(again.answer(), {mrna_strand: 'augccg'});
    assert.match(again.box.textContent, /restored from this browser/);
    assert.ok(again.item('mRNA (5′ to 3′), position 6 of 18: G'));
});

test('the answer also comes back in another tab and after a new login, but not for somebody else', async() => {
    const own = browser();
    const first = await attempt('gene', {attempt: {}}, own);
    type(first.field('mrna_strand'), 'AUG');
    await settle();
    const stranger = await attempt('gene', {attempt: {userid: 4}}, {tab: browser().tab, database: own.database});
    assert.equal(stranger.answer(), null);
    const next = browser();
    type((await attempt('gene', {attempt: {}}, next)).field('mrna_strand'), 'AUG');
    await settle();
    const other = await attempt('gene', {attempt: {}}, {tab: browser().tab, database: next.database});
    assert.deepEqual(other.answer(), {mrna_strand: 'AUG'});
});

test('a newer answer on the server wins over the copy', async() => {
    const own = browser();
    type((await attempt('gene', {attempt: {}}, own)).field('mrna_strand'), 'AUG');
    await settle();
    const saved = JSON.stringify({steps: {mrna_strand: 'GGG'}});
    const again = await attempt('gene', {answer: saved, attempt: {saved, received: '[["1", 0]]'}, change: (data) => {
        data.steps[0].value = 'GGG';
    }}, own);
    assert.deepEqual(again.answer(), {mrna_strand: 'GGG'});
    assert.equal(again.box.querySelector('[data-qtubio-restored]').textContent, '');
});

test('a browser without storage still takes answers', async() => {
    const tab = {getItem() {
        throw new Error('Denied');
    }, setItem() {
        throw new Error('Denied');
    }, removeItem() {
        throw new Error('Denied');
    }};
    const database = {open() {
        throw new Error('Denied');
    }};
    const gene = await attempt('gene', {attempt: {log: true}}, {tab, database});
    type(gene.field('mrna_strand'), 'AUG');
    assert.deepEqual(gene.answer(), {mrna_strand: 'AUG'});
});

const logged = async(t, own = browser()) => {
    t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date'], now: 1767225600000});
    const opening = attempts({q1: ['gene', {attempt: {log: true}}]}, own);
    await passes(t, 1);
    const [gene] = await opening;
    return gene;
};

test('the log is sent every minute, and typing is one action', async(t) => {
    const gene = await logged(t);
    ['A', 'AU', 'AUG'].forEach((value) => type(gene.field('mrna_strand'), value));
    await passes(t, 60);
    const [{args}] = server.named(LOG);
    assert.deepEqual(args.actions.map(({kind, value}) => [kind, value]), [['open', '{"steps":{}}'], ['change', 'AUG']]);
    await passes(t, 60);
    assert.equal(server.named(LOG).length, 1, 'Nothing new, so nothing is sent');
});

test('a server that hangs does not stop the log for ever', async(t) => {
    const gene = await logged(t);
    server.state = 'hanging';
    await passes(t, 61);
    assert.equal(server.named(LOG).length, 1);
    server.state = 'ok';
    type(gene.field('mrna_strand'), 'AUG');
    await passes(t, 61);
    assert.equal(server.named(LOG).length, 2);
});

test('after the login has ended, a hidden page sends nothing until somebody looks at it', async(t) => {
    await logged(t);
    server.state = 'loggedout';
    await passes(t, 61);
    assert.equal(server.named(LOG).length, 1);
    hide(true);
    await passes(t, 300);
    send(window, 'pagehide');
    assert.equal(server.named(LOG).length, 1);
    server.state = 'ok';
    hide(false);
    await settle();
    assert.equal(server.named(LOG).length, 2);
    assert.deepEqual(server.named(LOG)[1].args.actions, server.named(LOG)[0].args.actions);
});

test('a log that was not sent goes out from the next page, but only once', async(t) => {
    const own = browser();
    const gene = await logged(t, own);
    type(gene.field('mrna_strand'), 'AUG');
    server.state = 'refused';
    send(window, 'pagehide');
    await settle();
    // The first page is gone, and its timers with it.
    t.mock.timers.reset();
    t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date'], now: 1767225700000});
    const opening = attempts({q1: ['tree', {attempt: {}}]}, own);
    await passes(t, 1);
    await opening;
    assert.equal(server.named(LOG).length, 1);
    assert.equal(server.named(LOG)[0].args.actions.at(-1).value, 'AUG');
    await passes(t, 61);
    assert.equal(server.named(LOG).length, 1);
});

test('the texts of the messages are loaded before they are needed', async() => {
    await attempt('clinical');
    const {text} = await load('stage');
    assert.equal(text('noconnectiontitle'), 'No connection');
});
