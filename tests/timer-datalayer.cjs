const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const handlers = {};
const root = {
    getAttribute: name => name === 'data-ecd-layer-id' ? 'timer-fixture' : null,
    closest: () => ({ addEventListener: (name, callback) => { handlers[name] = callback; } }),
    addEventListener: (name, callback) => { handlers[name] = callback; },
};
let observer;
const window = { dataLayer: [{ event: 'gtm.js' }], IntersectionObserver: class {} };
const document = { readyState: 'complete', hidden: false,
    querySelectorAll: () => [root] };
vm.runInNewContext(fs.readFileSync('assets/timer-datalayer.js', 'utf8'), {
    window, document,
    IntersectionObserver: class {
        constructor(callback) { observer = callback; }
        observe() {}
        unobserve() {}
    },
});
observer([{ target: root, isIntersecting: true, intersectionRatio: 1 }]);
handlers.click({ isTrusted: true });
handlers['tickloom:timer-complete']();
assert.deepEqual(window.dataLayer.map(item => item.event),
    ['gtm.js', 'tickloom_timer_view', 'tickloom_timer_click', 'tickloom_timer_complete']);
assert.deepEqual(Object.keys(window.dataLayer[1]).sort(), ['event', 'tickloom_id', 'tickloom_plugin']);
assert.equal(window.dataLayer[1].tickloom_id, 'timer-fixture');
console.log('Timer dataLayer events passed.');
