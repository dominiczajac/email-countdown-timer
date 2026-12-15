/* Idempotent even when an optimizer re-executes the script. No polling or storage. */
(function () {
    'use strict';
    if (window.emailCountdownTimerRefreshInstalled) return;
    window.emailCountdownTimerRefreshInstalled = true;
    // A cached page can outlive an offer. Use one wake-up per deadline, even
    // when the image has stopped animating or the browser suspended this tab.
    function installExpiry() {
        document.querySelectorAll('.ecd-website[data-ecd-hide-at]').forEach(function (offer) {
            var end = Number(offer.dataset.ecdHideAt) * 1000;
            if (!Number.isFinite(end)) return;
            var timer;
            function check() {
                clearTimeout(timer);
                var left = end - Date.now();
                if (left <= 0) offer.hidden = true;
                else timer = setTimeout(check, Math.min(left, 2147483647));
            }
            document.addEventListener('visibilitychange', check);
            window.addEventListener('pageshow', check);
            check();
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', installExpiry, {once: true});
    else installExpiry();
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState !== 'visible') return;
        document.querySelectorAll('img[data-ecd-src]').forEach(function (image) {
            var source = image.getAttribute('data-ecd-src');
            if (!source) return;
            try {
                var url = new URL(source, document.baseURI);
                if (url.protocol !== 'https:' && url.protocol !== 'http:') return;
                if (url.searchParams.get('ecd_action') !== 'render' || !url.searchParams.get('ecd')) return;
                url.searchParams.set('_t', String(Date.now()));
                image.src = url.href;
            } catch (error) {
                // A malformed third-party rewrite must not stop other timers.
            }
        });
    });
}());
