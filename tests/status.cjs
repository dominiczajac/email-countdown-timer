'use strict';
// Explicit request/privacy/timeout contracts, independent of native browser tests.
const assert = require('node:assert/strict'), fs = require('node:fs'), vm = require('node:vm');
const code = fs.readFileSync('assets/status.js', 'utf8');
let checks = 0;
const check = (value, message) => { assert.ok(value, message); checks++; };
const settle = async () => { for (let i = 0; i < 3; i++) await new Promise(setImmediate); };
function harness({ ok = true, status = 200, mime = 'image/png', width = 300, network = false, hang = false, decodeHang = false,
    decodeError = false, blobHang = false, bodyFailure = false, sendy = false, bytes = Uint8Array.of(0), responseHeaders = {},
    target = 'https://example.test/?ecd_action=render&ecd=private-id&mode=static' } = {}) {
    const requests = [], timeouts = new Map(), revoked = [];
    let blobs = 0, bodyCancelled = false;
    const button = { hidden: true, disabled: false, dataset: { ectImageUrl: target, loading: 'Loading', success: 'Success', failure: 'Fixed failure',
        static: 'Static image', beforeSend: 'Scheduled snapshot', cacheWarning: 'Check the cache', decode: 'Cannot decode',
        size: 'Image is too large', network: 'Check the connection' },
        addEventListener(name, fn) { this.click = fn; } };
    const report = { value: JSON.stringify({ format: 1, checks: [{ status: 'pass' }], image_test: { status: 'not_run', code: 'not_run', http_status: null } }) };
    const result = { textContent: '' };
    const image = { hidden: true, naturalWidth: width, removeAttribute(name) { if (name === 'src') delete this.source; }, set src(value) { this.source = value; if (!decodeHang) queueMicrotask(() => decodeError ? this.onerror(new Error('private decode details')) : this.onload()); } };
    const destination = { value: '', dataset: { invalid: 'Invalid URL' }, addEventListener(name, handler) { this.input = handler; }, setCustomValidity(message) { this.validation = message; } };
    const output = { value: 'Untrusted textarea text' };
    const copy = { disabled: false };
    const destinationError = { textContent: '' };
    const anchor = { href: 'https://example.test/' };
    const template = { content: { querySelector: () => anchor }, get innerHTML() { return '<p><a href="' + anchor.href + '"><img></a></p>'; } };
    const root = { dataset: {}, hasAttribute: () => sendy,
        querySelector: selector => ({ 'button[data-ect-image-url]': button, img: image, '[data-ect-image-result]': result,
            ...(sendy ? { '[data-ect-email-destination]': destination, '[data-ect-sendy-html]': output, 'template[data-ect-sendy-template]': template,
                '[data-ect-copy="ect-sendy-html"]': copy, '#ect-email-destination-error': destinationError } : {}) })[selector] };
    class TestURL extends URL { static createObjectURL() { return 'blob:synthetic-result'; } static revokeObjectURL(value) { revoked.push(value); } }
    const context = vm.createContext({ URL: TestURL, AbortController, Blob, Promise, Date, document: { baseURI: 'https://example.test/', querySelectorAll: () => [root], getElementById: () => report },
        setTimeout(fn, delay) { check(delay === 15000, 'test has a bounded 15-second deadline'); const id = timeouts.size + 1; timeouts.set(id, fn); return id; }, clearTimeout(id) { timeouts.delete(id); },
        window: { fetch: async (url, options) => {
            requests.push({ url, options });
            if (hang) return new Promise((resolve, reject) => options.signal.addEventListener('abort', () => reject(new Error('private timeout details'))));
            if (network) throw new Error('private network error with host/path');
            const stream = new ReadableStream({
                start(controller) {
                    if (blobHang) {
                        options.signal.addEventListener('abort', () => controller.error(new Error('private body details')));
                    } else if (bodyFailure) {
                        controller.error(new Error('synthetic response interrupted'));
                    } else {
                        controller.enqueue(bytes);
                        if (bytes.length <= 16 * 1024 * 1024) controller.close();
                    }
                },
                cancel() { bodyCancelled = true; },
            });
            return { ok, status, headers: new Headers({ 'Content-Type': mime, ...responseHeaders }),
                body: { getReader() { blobs++; return stream.getReader(); } } };
        } }
    });
    const execute = () => vm.runInContext(code, context); execute();
    return { requests, button, report, image, result, destination, output, copy, destinationError,
        timeouts, revoked, execute, blobs: () => blobs, bodyCancelled: () => bodyCancelled,
        click: () => button.click(), expire: () => [...timeouts.values()].forEach(fn => fn()) };
}
async function main() {
    const h = harness();
    check(h.requests.length === 0 && !h.button.hidden, 'opening the page makes no automatic image request');
    h.execute(); h.click(); h.click(); await settle();
    check(h.requests.length === 1, 'optimizer reexecution and double-click cannot duplicate an in-flight request');
    const r = h.requests[0];
    check(r.options.credentials === 'omit' && r.options.cache === 'no-store' && r.options.referrerPolicy === 'no-referrer' && r.options.signal, 'image request omits cookies, cache and referrer with an abort signal');
    check(r.options.redirect === 'follow', 'the existing Status page still follows permitted redirects');
    check(new URL(r.url).searchParams.get('mode') === 'static' && new URL(r.url).searchParams.has('_t'), 'request uses the existing static route and explicit cache buster');
    check(!h.image.hidden && h.result.textContent === 'Success' && !h.button.disabled, 'decoded non-pixel image reports success and permits explicit retry');
    check(JSON.parse(h.report.value).image_test.http_status === 200 && !h.report.value.includes('private-id') && !h.report.value.includes('example.test'), 'copied result contains status only, not URL/campaign identity');
    check(h.revoked.length === 1 && h.timeouts.size === 0, 'success releases blob URL and timeout');
    for (const config of [{ ok: false, status: 403 }, { mime: 'text/html' }, { width: 1 }, { decodeError: true }, { network: true }]) {
        const f = harness(config); f.click(); await settle();
        check(JSON.parse(f.report.value).image_test.status === 'failed' && f.result.textContent.startsWith('Fixed failure') && f.image.hidden && !f.button.disabled, 'HTTP, MIME, pixel and network failures remain redacted and retryable');
        check(!f.report.value.includes('private') && f.timeouts.size === 0, 'failure never copies backend/network text and always clears its timeout');
        const expected = config.ok === false ? 'http_error' : config.mime ? 'not_image' : config.width === 1 ? 'error_pixel' : config.decodeError ? 'decode_error' : 'network_or_cors';
        check(JSON.parse(f.report.value).image_test.code === expected, 'failure report classifies the cause without exposing raw text');
        if (config.mime || config.ok === false) check(f.blobs() === 0, 'HTTP/MIME failure does not decode a response body');
    }
    for (const config of [{ hang: true }, { blobHang: true }, { decodeHang: true }]) {
        const t = harness(config); t.click(); await settle(); t.expire(); await settle();
        check(JSON.parse(t.report.value).image_test.status === 'failed' && JSON.parse(t.report.value).image_test.code === 'timeout' && !t.button.disabled && t.timeouts.size === 0, 'hung network/decode request can time out without permanent disabled controls');
    }
    const bad = harness({ target: 'javascript:alert(1)' }); bad.click(); await settle();
    check(bad.requests.length === 0 && JSON.parse(bad.report.value).image_test.code === 'invalid_target', 'malformed target never becomes a request');
    const sendy = harness({ sendy: true });
    sendy.destination.input();
    check(sendy.output.value === '' && sendy.destination.validation === 'Invalid URL', 'an invalid destination clears the snippet');
    check(sendy.copy.disabled && sendy.destinationError.textContent === 'Invalid URL', 'an invalid destination announces the error and disables copying');
    sendy.destination.value = 'https://example.test/offer';
    sendy.destination.input();
    check(sendy.output.value === '<p><a href="https://example.test/offer"><img></a></p>' && sendy.destination.validation === '', 'changing the destination rebuilds the snippet from server markup');
    check(!sendy.copy.disabled && sendy.destinationError.textContent === '', 'a valid destination makes the updated snippet available again');
    const frames = Buffer.from('R0lGODlhAwADAIEAAP8AAAAAAAAAAAAAACH/C05FVFNDQVBFMi4wAwEAAAAh+QQAZAAAACwAAAAAAwADAAAIBwABCBw4MCAAIfkEAWQAAQAsAAAAAAMAAwCBAAD/AAAAAAAAAAAACAcAAQgcODAgADs=', 'base64');
    const single = Buffer.from('R0lGODdhAwADAIEAAP8AAAAAAAAAAAAAACwAAAAAAwADAAAIBwABCBw4MCAAOw==', 'base64');
    const email = { sendy: true, mime: 'image/gif', target: 'https://example.test/?ecd_action=render&ecd=test&mode=email' };
    for (const [bytes, headers, message] of [
        [frames, { 'Cache-Control': 'no-store' }, 'Success'],
        [frames, { 'Cache-Control': 'no-store', Age: '12' }, 'Success Check the cache'],
        [frames, { 'Cache-Control': 'no-store', 'CF-Cache-Status': 'HIT' }, 'Success Check the cache'],
        [single, { 'Cache-Control': 'public' }, 'Static image Check the cache'],
        [single, { 'Cache-Control': 'no-store', 'X-Email-Countdown-Mode': 'static-before-send' }, 'Scheduled snapshot'],
        [frames.subarray(0, -1), { 'Cache-Control': 'no-store' }, 'Fixed failure Cannot decode'],
        [frames, { 'Content-Length': String(17 * 1024 * 1024) }, 'Fixed failure Image is too large']
    ]) {
        const probe = harness({ ...email, bytes, responseHeaders: headers });
        probe.click(); await settle();
        check(probe.result.textContent === message && probe.requests[0].options.redirect === 'error', 'email probe classifies the GIF or rejects it within the documented bounds');
    }
    for (const target of [
        email.target.replace('https:', 'http:'), email.target.replace('example.test', '127.0.0.1'),
        email.target.replace('example.test', 'example.local'), email.target.replace('example.test', 'user:secret@example.test')
    ]) {
        const probe = harness({ ...email, target });
        probe.click(); await settle();
        check(probe.requests.length === 0, 'email probe rejects an unsuitable public HTTPS target before making a request');
    }
    const interrupted = harness({ ...email, bodyFailure: true });
    interrupted.click(); await settle();
    check(interrupted.result.textContent === 'Fixed failure Check the connection', 'a response interrupted mid-download remains a network error');
    const streamed = harness({ ...email, bytes: new Uint8Array(16 * 1024 * 1024 + 1) });
    streamed.click(); await settle();
    check(streamed.result.textContent === 'Fixed failure Image is too large' && streamed.bodyCancelled(),
        'a response exceeding the streaming cap is cancelled without relying on Content-Length');
    const advertised = harness({ ...email, responseHeaders: { 'Content-Length': String(17 * 1024 * 1024) } });
    advertised.click(); await settle();
    check(advertised.requests[0].options.signal.aborted && advertised.blobs() === 0,
        'an oversized Content-Length aborts the download before reading the body');
    console.log(`STATUS JAVASCRIPT DOUBLES PASS: ${checks} assertions`);
}
main().catch(error => { console.error(error); process.exitCode = 1; });
