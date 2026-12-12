/* Administrator-only, explicit anonymous image test. No automatic requests or storage. */
(function () {
    'use strict';

    // GIF blocks are length-prefixed. Count image descriptors, never byte patterns inside compressed data.
    function gifImages(bytes) {
        if (bytes.length < 14 || !/^GIF8[79]a$/.test(String.fromCharCode.apply(null, bytes.subarray(0, 6)))) return 0;
        var index = 13, count = 0;
        function palette(flags) { return flags & 128 ? 3 * (2 << (flags & 7)) : 0; }
        index += palette(bytes[10]);
        while (index < bytes.length) {
            var marker = bytes[index++];
            if (marker === 59) return count;
            if (marker === 44) {
                if (index + 9 > bytes.length) return 0;
                index += 9 + palette(bytes[index + 8]) + 1;
                count++;
            } else if (marker === 33) {
                index++;
            } else {
                return 0;
            }
            while (index < bytes.length) {
                var length = bytes[index++];
                if (!length) break;
                index += length;
            }
        }
        return 0;
    }

    class ImageLimitError extends Error {}

    async function readImage(response) {
        var limit = 16 * 1024 * 1024;
        if (Number(response.headers.get('Content-Length')) > limit) throw new ImageLimitError();
        if (!response.body) throw new Error('body');
        var reader = response.body.getReader(), chunks = [], total = 0;
        while (true) {
            var part = await reader.read();
            if (part.done) break;
            total += part.value.length;
            if (total > limit) {
                reader.cancel().catch(() => {});
                throw new ImageLimitError();
            }
            chunks.push(part.value);
        }
        return new Blob(chunks, { type: (response.headers.get('Content-Type') || '').split(';')[0] });
    }

    function publicHttps(url) {
        return url.protocol === 'https:' && !url.username && !url.password && !url.hash
            && url.hostname.includes('.') && !/^[0-9.]+$/.test(url.hostname)
            && !/\.(?:localhost|local|internal)\.?$/i.test(url.hostname);
    }

    function install(root) {
    if (!root || root.dataset.installed) return;
    root.dataset.installed = '1';
    var email = root.hasAttribute('data-ect-email-probe');
    var button = root.querySelector('button[data-ect-image-url]');
    var image = root.querySelector('img');
    var result = root.querySelector('[data-ect-image-result]');
    var headers = root.querySelector('[data-ect-image-headers]');
    var report = document.getElementById('ect-status-report');
    if (!button || !image || !result || (!email && !report)) return;
    var destination = root.querySelector('[data-ect-email-destination]');
    var output = root.querySelector('[data-ect-sendy-html]');
    var template = root.querySelector('template[data-ect-sendy-template]');
    var copy = root.querySelector('[data-ect-copy="ect-sendy-html"]');
    var destinationError = root.querySelector('#ect-email-destination-error');
    var anchor = template && template.content.querySelector('a');
    if (destination && output && anchor) {
        destination.addEventListener('input', function () {
            try {
                var link = new URL(destination.value.trim());
                if (!/^https?:$/.test(link.protocol) || link.username || link.password) throw new Error();
                anchor.href = link.href;
                output.value = template.innerHTML;
                destination.setCustomValidity('');
                if (destinationError) destinationError.textContent = '';
                if (copy) copy.disabled = false;
            } catch {
                destination.setCustomValidity(destination.dataset.invalid);
                output.value = '';
                if (destinationError) destinationError.textContent = destination.dataset.invalid;
                if (copy) copy.disabled = true;
            }
        });
    }
    button.hidden = false;
    button.addEventListener('click', function () {
        if (button.disabled) return;
        button.disabled = true;
        image.hidden = true;
        if (headers) headers.textContent = '';
        result.textContent = button.dataset.loading;
        var controller = new AbortController();
        var reason = 'network_or_cors';
        var timeout = setTimeout(function () { reason = 'timeout'; controller.abort(); }, 15000);
        var status = null;
        var objectUrl = null;
        var mime = '', cache = '', age = '', cdn = '', mode = '', frames = 0;
        function record(state, code) {
            if (!report || email) return;
            var data = JSON.parse(report.value);
            data.image_test = { status: state, code: code, http_status: status };
            report.value = JSON.stringify(data, null, 2);
        }
        record('running', 'pending');
        Promise.resolve().then(function () {
            reason = 'invalid_target';
            var url = new URL(button.dataset.ectImageUrl, document.baseURI);
            if (!(email ? publicHttps(url) : /^https?:$/.test(url.protocol)) || url.searchParams.get('ecd_action') !== 'render'
                || !url.searchParams.get('ecd') || url.searchParams.get('mode') !== (email ? 'email' : 'static')) throw new Error('target');
            if (!email) url.searchParams.set('_t', String(Date.now()));
            reason = 'network_or_cors';
            return window.fetch(url.href, { credentials: 'omit', cache: 'no-store', redirect: email ? 'error' : 'follow', referrerPolicy: 'no-referrer', signal: controller.signal });
        }).then(async function (response) {
            status = response.status;
            mime = response.headers.get('Content-Type') || '';
            cache = response.headers.get('Cache-Control') || '';
            age = response.headers.get('Age') || '';
            cdn = response.headers.get('CF-Cache-Status') || response.headers.get('X-Cache') || '';
            mode = response.headers.get('X-Email-Countdown-Mode') || '';
            if (headers) headers.textContent = ('HTTP ' + status + ' · Content-Type: ' + (mime || '—')
                + ' · Cache-Control: ' + (cache || '—') + (age ? ' · Age: ' + age : '')
                + (cdn ? ' · CDN: ' + cdn : '') + (mode ? ' · Tickloom: ' + mode : '')).slice(0, 750);
            if (!response.ok) { reason = 'http_error'; throw new Error('http'); }
            if (!/^image\/(png|gif|webp)(;|$)/i.test(mime)) { reason = 'not_image'; throw new Error('mime'); }
            var blob;
            try {
                blob = await readImage(response);
            } catch (error) {
                if (error instanceof ImageLimitError) {
                    reason = 'size';
                    controller.abort();
                }
                throw error;
            }
            reason = 'decode_error';
            if (email && /^image\/gif(;|$)/i.test(mime)) {
                frames = gifImages(new Uint8Array(await blob.arrayBuffer()));
                if (!frames) throw new Error('gif');
            }
            return blob;
        }).then(function (blob) {
            return new Promise(function (resolve, reject) {
                controller.signal.addEventListener('abort', function () { reject(new Error('timeout')); }, { once: true });
                if (controller.signal.aborted) { reject(new Error('timeout')); return; }
                objectUrl = URL.createObjectURL(blob);
                image.onload = function () { if (image.naturalWidth > 1) resolve(); else { reason = 'error_pixel'; reject(new Error('pixel')); } };
                image.onerror = reject;
                image.src = objectUrl;
            });
        }).then(function () {
            image.hidden = false;
            result.textContent = !email ? button.dataset.success
                : mode === 'static-before-send' ? button.dataset.beforeSend
                : frames > 1 ? button.dataset.success : button.dataset.static;
            if (email && (!/\bno-store\b/i.test(cache) || /\bHIT\b/i.test(cdn) || Number(age) > 0)) {
                result.textContent += ' ' + button.dataset.cacheWarning;
            }
            record('pass', 'loaded');
        }).catch(function () {
            image.removeAttribute('src');
            var tips = { timeout: button.dataset.timeout, network_or_cors: button.dataset.network, http_error: button.dataset.http, not_image: button.dataset.mime, decode_error: button.dataset.decode, error_pixel: button.dataset.pixel, invalid_target: button.dataset.target, size: button.dataset.size || button.dataset.decode };
            result.textContent = button.dataset.failure + ' ' + (tips[reason] || '');
            record('failed', reason);
        }).finally(function () {
            clearTimeout(timeout);
            image.onload = image.onerror = null;
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            button.disabled = false;
        });
    });
    }
    document.querySelectorAll('[data-ect-image-test]').forEach(install);
}());
