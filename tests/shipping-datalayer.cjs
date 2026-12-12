const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const cutoff = '2033-05-18T03:33:30+00:00';
const epoch = Date.parse(cutoff) / 1000;
const header = `${epoch - 2}|${epoch}|1|${cutoff}`;

async function scenario(hiddenAcrossCutoff) {
    const nodes = Object.fromEntries(['[data-shipping-pending]', '[data-shipping-open]',
        '[data-shipping-cutoff]', '[data-shipping-closed]'].map(key => [key, { hidden: false }]));
    nodes['[data-shipping-cutoff] time'] = { dateTime: '' };
    for (const unit of ['h', 'm', 's']) nodes[`[data-ecd-unit="${unit}"]`] = { textContent: '' };
    const events = [];
    const root = { dataset: { ecdShipping: '/?ecd_action=render&ecd=timer-fixture&mode=static' },
        getAttribute: name => name === 'data-ecd-layer-id' ? 'timer-fixture' : null,
        dispatchEvent: event => events.push(event.type),
        toggleAttribute() {}, querySelector: key => nodes[key] };
    const handlers = {}, timers = new Map();
    let now = 1000, next = 0;
    const page = { hidden: false, readyState: 'complete',
        querySelectorAll: selector => selector === '[data-ecd-shipping]' ? [root] : [],
        addEventListener: (name, callback) => { handlers[name] = callback; } };
    const context = vm.createContext({
        window: { matchMedia: () => ({ matches: false }) }, document: page,
        performance: { now: () => now }, URL, Headers, AbortController,
        Event: class { constructor(type) { this.type = type; } },
        location: { origin: 'https://example.test', href: 'https://example.test/' },
        fetch: async () => ({ ok: true, headers: new Headers({ 'X-Tickloom-Shipping': header }) }),
        setTimeout: (callback, delay) => { const id = ++next; timers.set(id, { callback, delay }); return id; },
        clearTimeout: id => timers.delete(id),
    });
    vm.runInContext(fs.readFileSync('assets/live-countdown.js', 'utf8'), context);
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(nodes['[data-shipping-open]'].hidden, false);
    if (hiddenAcrossCutoff) {
        page.hidden = true;
        now += 10000;
        handlers.visibilitychange();
        page.hidden = false;
        handlers.visibilitychange();
        assert.deepEqual(events, [], 'a hidden tab must not report a stale completion');
    } else {
        now += 2000;
        const due = [...timers.values()];
        timers.clear();
        due.forEach(task => task.callback());
        assert.deepEqual(events, ['tickloom:timer-complete']);
        handlers.visibilitychange();
        assert.deepEqual(events, ['tickloom:timer-complete'], 'completion must not repeat');
    }
}

(async () => {
    await scenario(false);
    await scenario(true);
    console.log('Shipping cutoff completion passed.');
})().catch(error => { console.error(error); process.exitCode = 1; });
