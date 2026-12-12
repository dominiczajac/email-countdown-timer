/* Optional, browser-only dataLayer events. No network request or visitor identifiers. */
(function () {
    'use strict';
    if (window.tickloomTimerLayerInstalled) return;
    window.tickloomTimerLayerInstalled = true;

    function push(root, action) {
        var id = root.getAttribute('data-ecd-layer-id');
        if (!id || !/^[a-z0-9_%\-]{1,200}$/i.test(id)) return;
        var layer = window.dataLayer;
        if (layer !== undefined && !Array.isArray(layer)) return;
        window.dataLayer = layer || [];
        window.dataLayer.push({ event: 'tickloom_timer_' + action,
            tickloom_plugin: 'countdown', tickloom_id: id });
    }

    function install() {
        var seen = new WeakSet();
        var pending = new Set();
        var observer = window.IntersectionObserver ? new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!pending.has(entry.target) || !entry.isIntersecting || entry.intersectionRatio < 0.1 || document.hidden) return;
                pending.delete(entry.target);
                observer.unobserve(entry.target);
                push(entry.target, 'view');
            });
        }, { threshold: 0.1 }) : null;
        function register(root) {
            if (seen.has(root)) return;
            seen.add(root);
            var link = root.closest('a[href]');
            if (link) link.addEventListener('click', function (event) {
                if (event.isTrusted) push(root, 'click');
            });
            root.addEventListener('tickloom:timer-complete', function () { push(root, 'complete'); });
            // Never count an unseen view if this browser cannot measure visibility.
            if (observer) {
                pending.add(root);
                observer.observe(root);
            }
        }
        document.querySelectorAll('[data-ecd-layer-id]').forEach(register);
        if (window.MutationObserver && document.body) {
            new MutationObserver(function (changes) {
                changes.forEach(function (change) {
                    change.addedNodes.forEach(function (node) {
                        if (node.nodeType !== 1) return;
                        if (node.matches('[data-ecd-layer-id]')) register(node);
                        node.querySelectorAll('[data-ecd-layer-id]').forEach(register);
                    });
                });
            }).observe(document.body, { childList: true, subtree: true });
        }
        if (!observer) return;
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) return;
            pending.forEach(function (root) {
                observer.unobserve(root);
                observer.observe(root);
            });
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', install, { once: true });
    else install();
}());
