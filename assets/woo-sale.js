/* Only on an opted-in simple product. Page HTML never carries a stale sale deadline. */
(() => {
    const root = document.querySelector('[data-ecd-woo-sale]');
    if (!root || root.dataset.saleReady) return;
    const url = new URL(root.dataset.ecdWooSale, location.href);
    if (url.origin !== location.origin) return;
    root.dataset.saleReady = '1';
    const time = root.querySelector('time');
    const label = time?.closest('.ecd-live__deadline');
    const units = [...root.querySelectorAll('[data-sale-unit]')];
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let deadline = 0, displayed = 0, nextCheck = 0, timer, loading = false, failures = 0;

    function tick() {
        clearTimeout(timer);
        const now = performance.now();
        const left = Math.ceil((deadline - now) / 1000);
        root.hidden = left <= 0;
        if (document.hidden) return;
        if (nextCheck && now >= nextCheck) refresh();
        if (left > 0 && (!motion.matches || displayed !== deadline)) {
            const values = { d: Math.floor(left / 86400), h: Math.floor(left % 86400 / 3600),
                m: Math.floor(left % 3600 / 60), s: left % 60 };
            for (const unit of units) {
                const text = String(values[unit.dataset.saleUnit]).padStart(2, '0');
                unit.textContent = text;
                unit.style.setProperty('--ecd-length', text.length);
            }
            displayed = deadline;
        }
        const due = Math.min(deadline > now ? deadline : Infinity,
            nextCheck > now ? nextCheck : Infinity, left > 0 && !motion.matches ? now + 500 : Infinity);
        if (Number.isFinite(due)) timer = setTimeout(tick, Math.max(10, due - now));
    }

    async function refresh() {
        if (loading || document.hidden) return;
        loading = true;
        nextCheck = 0;
        const at = performance.now();
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 6000);
        try {
            url.searchParams.set('_tickloom', String(Date.now()));
            const response = await fetch(url, { credentials: 'omit', cache: 'no-store', redirect: 'error',
                referrerPolicy: 'no-referrer', signal: controller.signal });
            if (!response.ok) throw new Error();
            const state = await response.json();
            if (![state.now, state.end, state.start].every(Number.isSafeInteger) || state.now <= 0) throw new Error();
            failures = 0;
            const active = state.end > state.now;
            deadline = active ? at + state.end - state.now : 0;
            nextCheck = active ? Math.min(at + 60000, deadline)
                : state.start > state.now ? at + Math.max(1000, Math.min(60000, state.start - state.now)) : 0;
            if (label) label.classList.toggle('ecd-woo-sale__label-sr-only', state.showLabel === false);
            if (active && time) {
                const date = new Date(state.end);
                time.dateTime = date.toISOString();
                time.textContent = date.toLocaleString();
            }
        } catch {
            deadline = 0;
            if (++failures <= 4) nextCheck = performance.now() + 2000 * 2 ** (failures - 1);
        } finally {
            loading = false;
            clearTimeout(timeout);
            tick();
        }
    }
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) failures = 0;
        tick();
        refresh();
    });
    motion.addEventListener('change', () => { displayed = 0; tick(); });
    refresh();
})();
