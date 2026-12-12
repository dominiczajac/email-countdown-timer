const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const handlers = {};
const documentHandlers = {};
let mutationCallback;
const root = {
    getAttribute: name => name === 'data-ecd-layer-id' ? 'timer_%e6%b5%8b' : null,
    closest: () => ({ addEventListener: (name, callback) => { handlers[name] = callback; } }),
    addEventListener: (name, callback) => { handlers[name] = callback; },
};
let observer;
const window = { dataLayer: [{ event: 'gtm.js' }], IntersectionObserver: class {},
    MutationObserver: class { constructor(callback) { mutationCallback = callback; } observe() {} } };
const document = { readyState: 'complete', hidden: true, body: {},
    querySelectorAll: () => [root],
    addEventListener: (name, callback) => { documentHandlers[name] = callback; } };
vm.runInNewContext(fs.readFileSync('assets/timer-datalayer.js', 'utf8'), {
    window, document,
    IntersectionObserver: class {
        constructor(callback) { observer = callback; }
        observe() {}
        unobserve() {}
    },
    MutationObserver: window.MutationObserver,
});
observer([{ target: root, isIntersecting: true, intersectionRatio: 1 }]);
assert.equal(window.dataLayer.length, 1);
document.hidden = false;
documentHandlers.visibilitychange();
observer([{ target: root, isIntersecting: true, intersectionRatio: 1 }]);
observer([{ target: root, isIntersecting: true, intersectionRatio: 1 }]);
handlers.click({ isTrusted: true });
handlers['tickloom:timer-complete']();
assert.deepEqual(window.dataLayer.map(item => item.event),
    ['gtm.js', 'tickloom_timer_view', 'tickloom_timer_click', 'tickloom_timer_complete']);
assert.deepEqual(Object.keys(window.dataLayer[1]).sort(), ['event', 'tickloom_id', 'tickloom_plugin']);
assert.equal(window.dataLayer[1].tickloom_id, 'timer_%e6%b5%8b');
const dynamicHandlers = {};
const dynamic = {
    nodeType: 1, matches: () => true, querySelectorAll: () => [],
    getAttribute: name => name === 'data-ecd-layer-id' ? 'timer-dynamic' : null,
    closest: () => ({ addEventListener: (name, callback) => { dynamicHandlers[name] = callback; } }),
    addEventListener: (name, callback) => { dynamicHandlers[name] = callback; },
};
mutationCallback([{ addedNodes: [dynamic] }]);
mutationCallback([{ addedNodes: [dynamic] }]);
observer([{ target: dynamic, isIntersecting: true, intersectionRatio: 1 }]);
dynamicHandlers.click({ isTrusted: true });
assert.deepEqual(window.dataLayer.slice(-2).map(item => item.event),
    ['tickloom_timer_view', 'tickloom_timer_click'], 'a timer inserted later is registered once');
const fallbackHandlers = {};
const fallbackWindow = {};
vm.runInNewContext(fs.readFileSync('assets/timer-datalayer.js', 'utf8'), {
    window: fallbackWindow,
    document: { readyState: 'complete', querySelectorAll: () => [{
        getAttribute: () => 'timer-fallback',
        closest: () => ({ addEventListener: (name, callback) => { fallbackHandlers[name] = callback; } }),
        addEventListener: (name, callback) => { fallbackHandlers[name] = callback; },
    }] },
});
fallbackHandlers.click({ isTrusted: true });
fallbackHandlers['tickloom:timer-complete']();
assert.deepEqual(Array.from(fallbackWindow.dataLayer, item => item.event),
    ['tickloom_timer_click', 'tickloom_timer_complete'], 'without visibility measurement, only clicks and completions count');
console.log('Timer dataLayer events passed.');
