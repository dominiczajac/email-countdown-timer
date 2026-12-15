/* Local ticking. Optional browser deadlines and a lookup at a recurring deadline. */
(function () {
    'use strict';
    if (window.emailCountdownTimerLiveInstalled) return;
    window.emailCountdownTimerLiveInstalled = true;

    function scheduleHead(url, signal) {
        if (url.origin !== location.origin || url.searchParams.get('ecd_action') !== 'render'
            || url.searchParams.get('mode') !== 'static' || !url.searchParams.get('ecd')) {
            return Promise.reject(new Error('Invalid timer state URL'));
        }
        return fetch(url.href, { method: 'HEAD', credentials: 'omit', cache: 'no-store', redirect: 'error', referrerPolicy: 'no-referrer', signal });
    }

    function installShipping(root) {
        var url;
        try { url = new URL(root.dataset.ecdShipping, location.href); } catch (error) { return; }
        if (url.origin !== location.origin) return;
        var state = null, timer = null, inFlight = false, retryAt = 0;
        var activeShownCutoff = 0, completedCutoff = 0;
        var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
        function refresh() {
            if (inFlight || performance.now() < retryAt) return;
            inFlight = true;
            var start = performance.now();
            var controller = new AbortController();
            var timeout = setTimeout(function () { controller.abort(); }, 6000);
            url.searchParams.set('_t', Date.now());
            scheduleHead(url, controller.signal)
                .then(function (response) {
                    var data = (response.headers.get('X-Tickloom-Shipping') || '').match(/^(\d+)\|(\d+)\|([01])\|(\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2})$/);
                    if (!response.ok || !data) return;
                    if (Date.parse(data[4]) / 1000 !== Number(data[2])) return;
                    var interval = Number(data[2]) - Number(data[1]);
                    if (interval > 0 && interval <= 90000) {
                        state = { active: data[3] === '1', cutoff: Number(data[2]), until: start + interval * 1000, checkAt: start + 60000 };
                        var cutoff = root.querySelector('[data-shipping-cutoff] time');
                        if (cutoff.dateTime !== data[4]) {
                            cutoff.dateTime = data[4];
                            cutoff.textContent = data[4].slice(11, 16) + ' (UTC' + data[4].slice(19) + ')';
                        }
                    }
                }).catch(function () {}).finally(function () {
                    inFlight = false;
                    clearTimeout(timeout);
                    retryAt = performance.now() + 15000;
                    update();
                });
        }
        function update() {
            clearTimeout(timer);
            if (document.hidden) return;
            var now = performance.now();
            if (state && now >= state.until) {
                if (state.active && activeShownCutoff === state.cutoff && completedCutoff !== state.cutoff
                    && now - state.until <= 2000
                    && root.getAttribute('data-ecd-layer-id')) {
                    completedCutoff = state.cutoff;
                    root.dispatchEvent(new Event('tickloom:timer-complete'));
                }
                state = null;
            }
            if (!state || now >= state.checkAt) refresh();
            var active = !!(state && state.active);
            if (active) activeShownCutoff = state.cutoff;
            root.toggleAttribute('data-shipping-active', active);
            root.querySelector('[data-shipping-pending]').hidden = !!state;
            root.querySelector('[data-shipping-open]').hidden = !active;
            root.querySelector('[data-shipping-cutoff]').hidden = !active;
            root.querySelector('[data-shipping-closed]').hidden = !state || active;
            if (active) {
                var left = Math.max(0, Math.ceil((state.until - now) / 1000));
                var values = { h: Math.floor(left / 3600), m: Math.floor(left % 3600 / 60), s: left % 60 };
                Object.keys(values).forEach(function (unit) { root.querySelector('[data-ecd-unit="' + unit + '"]').textContent = String(values[unit]).padStart(2, '0'); });
            }
            var delay = active && !(reduced && reduced.matches) ? 1000 : 15000;
            if (state) delay = Math.min(delay, Math.max(100, state.until - now));
            timer = setTimeout(update, delay);
        }
        document.addEventListener('visibilitychange', update);
        update();
    }

    function install() {
        document.querySelectorAll('[data-ecd-shipping]').forEach(installShipping);
        document.querySelectorAll('.ecd-live[data-ecd-deadline]').forEach(function (root) {
            var rawDeadline = root.getAttribute('data-ecd-deadline');
            if (!/^-?\d+$/.test(rawDeadline || '')) return;
            var deadline = Number(rawDeadline);
            var digits = root.querySelector('.ecd-live__digits');
            if (!Number.isSafeInteger(deadline) || !digits) return;
            var cachedControl = root.querySelector('.ecd-live__controls');
            if (cachedControl) cachedControl.remove();
            var hideOffer = root.closest('.ecd-website[data-ecd-hide-evergreen]');
            var reduced = !document.body.hasAttribute('data-tickloom-preview-document') && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
            var timeout = null;
            var ended = false;
            var previousRemaining = null;
            var imageAttempted = false;
            var firstUpdate = true;
            var duration = Number(root.getAttribute('data-ecd-duration'));
            var notBefore = Number(root.getAttribute('data-ecd-not-before')) || 0;
            var storageKey = root.getAttribute('data-ecd-storage');
            var scheduleUrl = root.getAttribute('data-ecd-schedule-url');
            var checking = false;
            var retryAfter = 0;
            var attempts = 0;
            var serverOffset = 0;
            var rolling = Boolean(scheduleUrl);
            var initialized = false;
            var storageUnavailable = false;

            function evergreenDeadline(now) {
                if (!storageKey || duration < 60 || duration > 2592000) return null;
                try {
                    var stored = localStorage.getItem(storageKey);
                    if (stored === null) {
                        localStorage.setItem(storageKey, String(now + duration));
                        return now + duration;
                    }
                    var saved = Number(stored);
                    return Number.isSafeInteger(saved) && saved > 0 && saved <= now + duration ? saved : null;
                } catch (error) {
                    // Fail closed rather than restarting an offer on each visit.
                    return null;
                }
            }

            function nextDeadline() {
                if (checking || Date.now() < retryAfter) return;
                var url;
                try {
                    url = new URL(scheduleUrl, document.baseURI);
                    if (url.origin !== location.origin || url.searchParams.get('ecd_action') !== 'render'
                        || url.searchParams.get('mode') !== 'static' || !url.searchParams.get('ecd')) {
                        scheduleUrl = '';
                        return;
                    }
                } catch (error) {
                    scheduleUrl = '';
                    return;
                }
                checking = true;
                attempts++;
                scheduleHead(url)
                    .then(function (response) {
                        var schedule = (response.headers.get('X-Email-Countdown-Schedule') || '').split('|');
                        var next = Number(schedule[0]);
                        var now = Number(schedule[4]);
                        if (!Number.isSafeInteger(next) || !Number.isSafeInteger(now) || now < 1
                            || schedule.length !== 5 || !schedule[1] || !schedule[2] || !/^[01]$/.test(schedule[3])
                            || (schedule[3] === '1' && next <= now)) return;
                        deadline = next;
                        serverOffset = now * 1000 - Date.now();
                        attempts = 0;
                        var time = root.querySelector('.ecd-live__deadline time');
                        if (time) {
                            time.dateTime = schedule[1];
                            time.textContent = schedule[2];
                        }
                        if (schedule[3] === '0') {
                            scheduleUrl = '';
                            rolling = false;
                        }
                        firstUpdate = true;
                    })
                    .catch(function () {})
                    .finally(function () {
                        checking = false;
                        if (attempts >= 4) scheduleUrl = '';
                        retryAfter = Date.now() + 15000;
                        update();
                    });
            }

            function endImage() {
                if (imageAttempted) return;
                var preview = root.querySelector('[data-ecd-preview-end]');
                if (preview) {
                    imageAttempted = true;
                    function showPreview() {
                        if (preview.naturalWidth <= 1) return;
                        preview.hidden = false;
                        digits.hidden = true;
                    }
                    if (preview.complete) showPreview();
                    else preview.addEventListener('load', showPreview, {once: true});
                    return;
                }
                var source = root.getAttribute('data-ecd-end-image');
                if (!source) return;
                imageAttempted = true;
                try {
                    var url = new URL(source, document.baseURI);
                    if ((url.protocol !== 'https:' && url.protocol !== 'http:') || url.searchParams.get('ecd_action') !== 'render' || url.searchParams.get('mode') !== 'end' || !url.searchParams.get('ecd')) return;
                    var image = document.createElement('img');
                    image.className = 'ecd-live__end-image';
                    image.alt = root.getAttribute('aria-label') || '';
                    image.referrerPolicy = 'no-referrer';
                    image.setAttribute('data-no-lazy', '1');
                    image.onload = function () {
                        if (image.naturalWidth > 1) digits.hidden = true;
                        else image.remove();
                    };
                    image.onerror = function () { image.remove(); };
                    image.src = url.href;
                    root.querySelector('.ecd-live__stage').appendChild(image);
                } catch (error) {
                    // Zero digits and the exact deadline remain available.
                }
            }

            function update() {
                clearTimeout(timeout);
                timeout = null;
                if (document.visibilityState === 'hidden' || storageUnavailable) return;
                if (!initialized) {
                    initialized = true;
                    if (duration) {
                        var now = Math.floor(Date.now() / 1000);
                        var local = evergreenDeadline(now);
                        if (local === null) {
                            // Keep the neutral snapshot, not an expired offer.
                            storageUnavailable = true;
                            return;
                        }
                        deadline = local;
                        var accessible = root.querySelector('[data-ecd-local-deadline]');
                        var note = root.querySelector('[data-ecd-start-note]');
                        if (accessible && note) {
                            var expiry = new Date(local * 1000);
                            var time = accessible.querySelector('time');
                            time.dateTime = expiry.toISOString();
                            time.textContent = expiry.toLocaleString();
                            accessible.hidden = false;
                            note.hidden = true;
                        }
                    }
                }
                var paused = reduced && reduced.matches;
                var untilExpiry = deadline * 1000 - Date.now();
                if (hideOffer && untilExpiry <= 0) hideOffer.hidden = true;
                if (!paused || firstUpdate || (hideOffer && untilExpiry <= 0)) {
                    firstUpdate = false;
                    var remaining = Math.max(0, deadline - Math.max(notBefore, Math.floor((Date.now() + serverOffset) / 1000)));
                    var values = { d: Math.floor(remaining / 86400), h: Math.floor(remaining % 86400 / 3600), m: Math.floor(remaining % 3600 / 60), s: remaining % 60 };
                    digits.querySelectorAll('[data-ecd-unit]').forEach(function (node) {
                        var text = String(values[node.getAttribute('data-ecd-unit')]).padStart(2, '0');
                        node.textContent = text;
                        node.style.setProperty('--ecd-length', String(text.length));
                    });
                    var hideDays = root.getAttribute('data-ecd-hide-days') === '1' && values.d === 0;
                    var day = digits.querySelector('[data-ecd-unit="d"]');
                    if (day) day.parentElement.hidden = hideDays;
                    digits.classList.toggle('ecd-live__digits--three', hideDays);
                    ended = remaining === 0;
                    if (ended && previousRemaining > 0 && (Date.now() + serverOffset) / 1000 - deadline <= 2
                        && root.getAttribute('data-ecd-layer-id')) {
                        root.dispatchEvent(new Event('tickloom:timer-complete'));
                    }
                    previousRemaining = remaining;
                    if (ended && scheduleUrl) nextDeadline();
                    else if (ended && !rolling && !hideOffer) endImage();
                }
                if (paused && hideOffer && untilExpiry > 0) timeout = setTimeout(update, Math.min(untilExpiry, 2147483647));
                else if (!paused && !ended) timeout = setTimeout(update, 1000 - Date.now() % 1000);
                else if (!paused && ended && scheduleUrl && !checking) timeout = setTimeout(update, Math.max(1000, retryAfter - Date.now()));
            }

            document.addEventListener('visibilitychange', update);
            if (reduced && reduced.addEventListener) reduced.addEventListener('change', update);
            update();
        });
    }
    // Also work when an optimizer moves the footer script to the document head.
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', install, { once: true });
    else install();
}());
