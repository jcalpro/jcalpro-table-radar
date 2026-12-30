const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const source = fs.readFileSync(path.join(__dirname, '../assets/jcalpro-table-radar.js'), 'utf8');

function setup(names = [['wp_actionscheduler_logs', '1'], ['wp_posts', '0'], ['wp_actionscheduler_actions', '0'], ['wp_cache', '1']]) {
    const rows = names.map(([name, large]) => ({
        hidden: false,
        getAttribute: key => ({
            'data-jcalpro-radar-name': name,
            'data-jcalpro-radar-large': large
        })[key]
    }));
    const element = fields => ({
        listeners: {},
        addEventListener(event, callback) { this.listeners[event] = callback; },
        ...fields
    });
    const controls = element({hidden: true});
    const input = element({value: ''});
    const large = element({checked: false});
    const body = {querySelectorAll: () => rows};
    const status = {getAttribute: () => '%1$d of %2$d tables shown', textContent: ''};
    const elements = {
        'jcalpro-radar-controls': controls,
        'jcalpro-radar-filter': input,
        'jcalpro-radar-large-only': large,
        'jcalpro-radar-rows': body,
        'jcalpro-radar-filter-status': status
    };
    vm.runInNewContext(source, {document: {getElementById: id => elements[id]}});
    return {controls, input, large, rows, status};
}

test('initial inventory displays all rows and controls', () => {
    const s = setup();
    assert.equal(s.controls.hidden, false);
    assert.equal(s.status.textContent, '4 of 4 tables shown');
    assert.ok(s.rows.every(r => !r.hidden));
});

test('literal search is case-insensitive, trimmed and reversible', () => {
    const s = setup();
    s.input.value = ' ACTIONSCHEDULER ';
    s.input.listeners.input();
    assert.deepEqual(s.rows.map(r => r.hidden), [false, true, false, true]);
    assert.equal(s.status.textContent, '2 of 4 tables shown');
    s.input.value = '[';
    s.input.listeners.input();
    assert.equal(s.status.textContent, '0 of 4 tables shown');
    s.input.value = '';
    s.input.listeners.input();
    assert.ok(s.rows.every(r => !r.hidden));
});

test('large-only filter combines with name search', () => {
    const s = setup();
    s.large.checked = true;
    s.large.listeners.change();
    assert.deepEqual(s.rows.map(r => r.hidden), [false, true, true, false]);
    s.input.value = 'actionscheduler';
    s.input.listeners.input();
    assert.deepEqual(s.rows.map(r => r.hidden), [false, true, true, true]);
    assert.equal(s.status.textContent, '1 of 4 tables shown');
    s.large.checked = false;
    s.large.listeners.change();
    assert.equal(s.status.textContent, '2 of 4 tables shown');
});

test('empty inventory and initial page without inventory are safe', () => {
    const s = setup([]);
    assert.equal(s.status.textContent, '0 of 0 tables shown');
    assert.doesNotThrow(() => vm.runInNewContext(source, {document: {getElementById: () => null}}));
});
