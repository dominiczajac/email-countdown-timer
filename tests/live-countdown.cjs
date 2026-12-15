'use strict';
// Deterministic DOM/clock doubles; real WordPress/browser checks run separately.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const code = fs.readFileSync('assets/live-countdown.js', 'utf8');
let checks = 0;
function check(value, name) { assert.ok(value, name); checks++; }
function harness({ remaining = 90061, reduced = false, loading = false, end = '', count = 1, rawDeadline, hideDays = false, schedule = '', header = '', duration = 0, storage = new Map(), hideOffer = null, layerId = '' } = {}) {
    let now = 2000000000000, next = 0;
    const events = {}, mediaEvents = {}, timers = new Map(), images = [], requests = [];
    const roots = Array.from({ length: count }, () => {
        const values = Object.fromEntries(['d', 'h', 'm', 's'].map(unit => [unit, { textContent: '99', style: { setProperty() {} }, parentElement: { hidden: false }, getAttribute: () => unit }]));
        const classes = new Set();
        const digits = { hidden: false, classes, classList: { toggle(name, enabled) { if (enabled) classes.add(name); else classes.delete(name); } }, querySelector: () => values.d, querySelectorAll: () => Object.values(values) };
        const cachedControl = { removed: false, remove() { this.removed = true; } };
        const stage = { children: [], appendChild(image) { this.children.push(image); } };
        const time = {}, localDeadline = { hidden: true, querySelector: () => time }, note = { hidden: false };
        return { closest: () => hideOffer, values, digits, cachedControl, stage, time, localDeadline, note, completed: [],
            getAttribute(name) { return { 'data-ecd-deadline': rawDeadline === undefined ? String(now / 1000 + remaining) : rawDeadline, 'data-ecd-hide-days': hideDays ? '1' : '0', 'data-ecd-end-image': end, 'data-ecd-schedule-url': schedule, 'data-ecd-duration': String(duration), 'data-ecd-storage': 'tickloom-ect:test', 'data-ecd-layer-id': layerId, 'aria-label': 'Saved alt' }[name]; },
            dispatchEvent(event) { this.completed.push(event.type); },
            querySelector(selector) { return { '.ecd-live__digits': digits, '.ecd-live__controls': cachedControl, '.ecd-live__stage': stage, '[data-ecd-local-deadline]': localDeadline, '[data-ecd-start-note]': note }[selector]; }
        };
    });
    const document = { body: {hasAttribute: () => false}, visibilityState: 'visible', readyState: loading ? 'loading' : 'complete', baseURI: 'https://example.test/', querySelectorAll: () => roots,
        addEventListener(name, fn) { (events[name] ||= []).push(fn); },
        createElement(type) { assert.equal(type, 'img'); const img = { setAttribute() {}, remove() { this.removed = true; } }; images.push(img); return img; }
    };
    const media = { matches: reduced, addEventListener(name, fn) { mediaEvents[name] = fn; } };
    const window = { matchMedia: () => media };
    class Clock extends Date { static now() { return now; } }
    const context = vm.createContext({ window, document, URL, location: { origin: 'https://example.test' },
        localStorage: { getItem: key => storage.get(key) ?? null, setItem: (key, value) => storage.set(key, value) },
        fetch: async (url, options) => { requests.push([url, options]); return { headers: new Headers({ 'X-Email-Countdown-Schedule': header }) }; },
        Date: Clock, Event: class { constructor(type) { this.type = type; } }, setTimeout(fn, delay) { const id = ++next; timers.set(id, { fn, delay }); return id; }, clearTimeout(id) { timers.delete(id); } });
    const execute = () => vm.runInContext(code, context);
    execute();
    return { roots, timers, images, events, document, execute, requests,
        fire(name) { (events[name] || []).forEach(fn => fn()); },
        advance(ms) { now += ms; const due = [...timers.values()]; timers.clear(); due.forEach(t => t.fn()); },
        visibility(state) { document.visibilityState = state; (events.visibilitychange || []).forEach(fn => fn()); },
        motion(matches) { media.matches = matches; mediaEvents.change({ matches }); }
    };
}
const wrapper = {};
const personal = harness({duration: 60, reduced: true, hideOffer: wrapper});
personal.advance(61000);
check(wrapper.hidden, 'evergreen copy expires even with paused digits');
const h = harness();
const r = h.roots[0];
check(Object.values(r.values).map(v => v.textContent).join(':') === '01:01:01:01', 'same day/hour/minute/second split as images');
check(r.cachedControl.removed && h.timers.size === 1, 'legacy control removed with exactly one scheduled tick');
h.advance(10000);
check(r.values.s.textContent === '51', 'delayed ticks recalculate from the absolute deadline, not tick count');
h.motion(true);
const snapshot = r.values.s.textContent;
h.advance(20000);
check(h.timers.size === 0 && r.values.s.textContent === snapshot, 'pause freezes digits and removes scheduled work');
h.motion(false);
check(r.values.s.textContent === '31' && h.timers.size === 1, 'resume catches up to the absolute deadline');
h.visibility('hidden');
check(h.timers.size === 0, 'hidden page suspends its timer');
h.advance(30000); h.visibility('visible');
check(r.values.s.textContent === '01' && h.timers.size === 1, 'visible page catches up without a network refresh');
h.execute();
check(h.timers.size === 1 && h.events.visibilitychange.length === 1, 'optimizer reexecution does not duplicate timers or listeners');
h.motion(true);
check(h.timers.size === 0, 'a new reduced-motion preference pauses ongoing ticking');
const reduced = harness({ reduced: true });
check(reduced.timers.size === 0 && reduced.roots[0].values.s.textContent === '01', 'reduced motion starts paused with a current snapshot even from cached markup');
reduced.motion(false);
check(reduced.timers.size === 1, 'restoring ordinary motion resumes ticking');
const expiry = harness({ remaining: 2, end: '/?ecd_action=render&ecd=example&mode=end' });
check(expiry.images.length === 0, 'no image request before expiry');
expiry.advance(3000);
check(expiry.images.length === 1 && expiry.timers.size === 0, 'expiry stops ticking and requests the static end image once');
const trackedExpiry = harness({ remaining: 2, layerId: 'timer-fixture' });
trackedExpiry.advance(3000);
trackedExpiry.visibility('hidden'); trackedExpiry.visibility('visible');
check(trackedExpiry.roots[0].completed.length === 1 && trackedExpiry.roots[0].completed[0] === 'tickloom:timer-complete',
    'opted-in live timers dispatch completion once when crossing their deadline');
check(Object.values(expiry.roots[0].values).every(v => v.textContent === '00'), 'expired values never become negative');
expiry.visibility('hidden'); expiry.visibility('visible'); expiry.execute();
check(expiry.images.length === 1, 'expiry and visibility cannot repeat the end-image request');
expiry.images[0].naturalWidth = 400; expiry.images[0].onload();
check(expiry.roots[0].digits.hidden && expiry.images[0].alt === 'Saved alt' && expiry.images[0].referrerPolicy === 'no-referrer', 'loaded end image replaces zero digits with saved accessible name');
const broken = harness({ remaining: -1, end: '/?ecd_action=render&ecd=example&mode=end' });
broken.images[0].onerror();
check(!broken.roots[0].digits.hidden && broken.images[0].removed, 'missing end image retains readable zero digits');
const pixel = harness({ remaining: -1, end: '/?ecd_action=render&ecd=example&mode=end' });
pixel.images[0].naturalWidth = 1; pixel.images[0].onload();
check(!pixel.roots[0].digits.hidden && pixel.images[0].removed, 'renderer error pixel does not hide fallback digits');
const unsafe = harness({ remaining: -1, end: 'javascript:alert(1)' });
check(unsafe.images.length === 0 && unsafe.timers.size === 0, 'invalid image URL never becomes a request');
const head = harness({ loading: true, count: 2 });
check(head.timers.size === 0, 'optimizer head execution waits for the DOM');
head.fire('DOMContentLoaded');
check(head.timers.size === 2 && head.roots.every(root => root.cachedControl.removed), 'multiple block instances initialize independently');
const threshold = harness({ remaining: 86401, hideDays: true });
check(threshold.roots[0].values.d.textContent === '01' && !threshold.roots[0].values.d.parentElement.hidden, 'hide days preserves whole days above the 24-hour threshold');
threshold.advance(2000);
check(threshold.roots[0].values.d.parentElement.hidden && threshold.roots[0].digits.classes.has('ecd-live__digits--three') && threshold.roots[0].values.h.textContent === '23', 'crossing below 24 hours updates the days column and layout exactly as images');
threshold.advance(-3000);
check(!threshold.roots[0].values.d.parentElement.hidden && !threshold.roots[0].digits.classes.has('ecd-live__digits--three'), 'clock correction can restore a cached hidden days column');
const visibleZero = harness({ remaining: 1 });
check(!visibleZero.roots[0].values.d.parentElement.hidden, 'zero days remain visible when hide-days is off');
for (const rawDeadline of ['', 'NaN', 'Infinity', '1e3', '9007199254740992']) {
    const invalid = harness({ rawDeadline });
    check(invalid.timers.size === 0 && invalid.roots[0].values.s.textContent === '99', 'malformed deadline remains an unenhanced snapshot: ' + rawDeadline);
}
const storage = new Map();
const evergreen = harness({ duration: 60, storage });
const local = evergreen.roots[0];
check(!local.localDeadline.hidden && local.note.hidden && Date.parse(local.time.dateTime) === 2000000060000,
    'evergreen exposes the locally initialized expiry without announcing changing digits');
evergreen.advance(10000);
check(Date.parse(local.time.dateTime) === 2000000060000 && harness({ duration: 60, storage }).roots[0].time.dateTime === local.time.dateTime,
    'the accessible expiry remains stable during ticks and after a reload');
const forged = harness({ duration: 60, end: '/?ecd_action=render&ecd=example&mode=end', storage: new Map([['tickloom-ect:test', '9007199254740990']]) });
forged.visibility('hidden'); forged.visibility('visible');
check(forged.roots[0].localDeadline.hidden && !forged.roots[0].note.hidden && forged.timers.size === 0 && forged.images.length === 0,
    'an invalid stored timestamp keeps the inactive snapshot without showing an expiry image');
(async () => {
    const schedule = '/?ecd_action=render&ecd=example&mode=static';
    const flush = () => new Promise(resolve => setImmediate(resolve));
    const rolling = harness({ remaining: 1, schedule, header: '2000000010|2033-05-18T03:33:30+00:00|2033-05-18 (UTC)|1|2000000003' });
    rolling.advance(2000);
    await flush();
    check(rolling.requests.length === 1 && rolling.requests[0][1].method === 'HEAD'
        && rolling.requests[0][1].credentials === 'omit' && rolling.roots[0].values.s.textContent === '07', 'renew via existing image HEAD and use the server clock');
    const failure = harness({ remaining: 1, schedule, end: '/?ecd_action=render&ecd=example&mode=end' });
    for (let index = 0; index < 5; index++) {
        failure.advance(16000);
        await flush();
    }
    check(failure.requests.length === 4 && failure.timers.size === 0 && failure.images.length === 0,
        'outages stop renewing without prematurely showing a recurring campaign’s expiry image');
    console.log(`LIVE COUNTDOWN DOUBLES PASS: ${checks} assertions`);
})().catch(error => { console.error(error); process.exitCode = 1; });
