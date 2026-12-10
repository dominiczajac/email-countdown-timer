/* Tickloom editor tabs. Hidden panels stay enabled and belong to one form. */
(() => {
    'use strict';
    const group = document.querySelector('[data-tickloom-edit-tabs]');
    if (!group?.closest?.('form')) return;
    const form = group.closest('form');
    const list = group.querySelector('[data-tickloom-tablist]');
    const toggle = group.querySelector('[data-tickloom-show-all]');
    if (!list || !toggle) return;
    const buttons = Array.from(list.querySelectorAll('button[data-panel]'));
    const panels = buttons.map(button => document.getElementById(button.dataset.panel));
    if (!buttons.length || panels.some(panel => !panel || !form.contains(panel))) return;
    let selected = 0;
    let showingAll = false;
    let reportingInvalid = false;

    function update(index, all = false) {
        selected = index;
        showingAll = all;
        toggle.setAttribute('aria-pressed', String(all));
        if (all) list.removeAttribute('role');
        else list.setAttribute('role', 'tablist');
        panels.forEach((panel, i) => {
            const button = buttons[i];
            panel.hidden = !all && i !== index;
            if (all) {
                button.removeAttribute('role');
                button.removeAttribute('aria-selected');
                panel.removeAttribute('role');
                panel.removeAttribute('aria-labelledby');
                button.removeAttribute('tabindex');
            } else {
                button.setAttribute('role', 'tab');
                button.setAttribute('aria-selected', String(i === index));
                panel.setAttribute('role', 'tabpanel');
                panel.setAttribute('aria-labelledby', button.id);
                button.tabIndex = i === index ? 0 : -1;
            }
            if (!panel.hidden) requestAnimationFrame(() => {
                panel.querySelectorAll('.CodeMirror').forEach(editor => editor.CodeMirror?.refresh());
            });
        });
    }

    function panelIndex(target) {
        return target ? panels.findIndex(panel => panel.contains(target)) : -1;
    }

    function reveal(target) {
        const index = panelIndex(target);
        if (index < 0) return;
        if (!showingAll && index !== selected) update(index);
        for (let ancestor = target.parentElement; ancestor && ancestor !== form; ancestor = ancestor.parentElement) {
            if (ancestor.tagName === 'DETAILS') ancestor.open = true;
        }
    }

    function fromHash(hash) {
        return hash.startsWith('#') ? document.getElementById(hash.slice(1)) : null;
    }

    function choose(index) {
        update(index);
        history.replaceState(null, '', '#' + panels[index].id);
    }

    buttons.forEach((button, index) => {
        button.addEventListener('click', () => choose(index));
        button.addEventListener('keydown', event => {
            if (showingAll) return;
            const last = buttons.length - 1;
            const rtl = getComputedStyle(list).direction === 'rtl';
            const step = event.key === 'ArrowRight' ? (rtl ? -1 : 1) : event.key === 'ArrowLeft' ? (rtl ? 1 : -1) : 0;
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? last : step ? (index + step + buttons.length) % buttons.length : -1;
            if (next !== -1) {
                event.preventDefault();
                choose(next);
                buttons[next].focus();
            }
        });
    });
    toggle.addEventListener('click', () => {
        if (showingAll) choose(selected);
        else {
            update(selected, true);
            history.replaceState(null, '', '#tickloom-all');
        }
    });
    document.addEventListener('click', event => {
        const anchor = event.target.closest?.('a[href^="#"]');
        if (anchor) reveal(fromHash(anchor.hash));
    }, true);
    addEventListener('hashchange', () => {
        if (location.hash === '#tickloom-all') update(selected, true);
        else {
            const index = panelIndex(fromHash(location.hash));
            if (index >= 0) update(index);
        }
    });
    form.addEventListener('invalid', event => {
        if (reportingInvalid) return;
        reportingInvalid = true;
        reveal(event.target);
        setTimeout(() => { reportingInvalid = false; }, 0);
    }, true);

    const error = form.querySelector('[aria-invalid="true"], .tickloom-pb-field-error, .ect-error:not(:empty)');
    const initialError = panelIndex(error);
    const initialHash = panelIndex(fromHash(location.hash));
    update(Math.max(0, initialError >= 0 ? initialError : initialHash), location.hash === '#tickloom-all');
    group.hidden = false;
})();

/* Explicit saves and local controls; the saved iframe clock ticks locally. */
(() => {
    'use strict';
    document.querySelectorAll('[data-ect-auto-timezone]').forEach(marker => {
        const select = document.getElementById(marker.dataset.ectAutoTimezone);
        try {
            const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
            if (!select) return;
            const options = Array.from(select.options);
            const initial = options.find(option => option.defaultSelected) || options[0];
            // A fast interaction or restored form can precede this footer script.
            // Preserve a selection that already differs from the server default.
            if (initial && select.value !== initial.value) return;
            const match = options.find(option => option.value === zone) || options.find(option => {
                try { return Intl.DateTimeFormat(undefined, { timeZone: option.value }).resolvedOptions().timeZone === zone; }
                catch (_) { return false; }
            });
            if (match) select.value = match.value;
        } catch (_) { /* Keep the configured WordPress timezone as fallback. */ }
    });
    const root = document.querySelector('[data-ect-admin]');
    if (!root) return;
    root.querySelectorAll('[data-ect-disclosure]').forEach(section => { if (!section.querySelector('[aria-invalid="true"]')) section.open = false; });
    const form = root.querySelector('#ect-editor');
    const summary = root.querySelector('#ect-errors');
    let allowNavigation = false;
    const announce = message => {
        if (window.wp && wp.a11y) wp.a11y.speak(message, 'polite');
    };
    const reveal = field => {
        let parent = field.parentElement;
        while (parent && parent !== root) { if (parent.tagName === 'DETAILS') parent.open = true; parent = parent.parentElement; }
        field.focus();
    };
    if (summary) {
        summary.addEventListener('click', event => {
            const link = event.target.closest('a[href^="#ect-"]');
            if (!link) return;
            const field = document.getElementById(link.hash.slice(1));
            if (field) { event.preventDefault(); reveal(field); }
        });
        if (!summary.hidden) { summary.querySelectorAll('a').forEach(link => { const field = document.getElementById(link.hash.slice(1)); if (field) { const details = field.closest('details'); if (details) details.open = true; } }); summary.focus(); }
    }
    if (form) {
        const mode = form.elements.schedule_mode;
        if (mode) {
            const fields = {
                deadline: ['fixed', 'repeat', 'sent'],
                repeat_every_days: ['repeat'],
                deadline_list: ['dates'],
                duration_minutes: ['evergreen', 'sent'],
                shipping_cutoff: ['shipping'], shipping_days: ['shipping'], shipping_holidays: ['shipping'],
                shipping_exceptions: ['shipping'], shipping_closed_text: ['shipping']
            };
            const showTiming = () => Object.entries(fields).forEach(([name, modes]) => {
                const field = form.elements[name];
                const wrapper = field?.closest('.ect-field');
                if (!wrapper) return;
                const visible = modes.includes(mode.value);
                wrapper.hidden = !visible;
                field.disabled = !visible;
                field.required = visible && !['shipping_holidays', 'shipping_exceptions', 'shipping_closed_text'].includes(name);
            });
            mode.addEventListener('change', showTiming);
            showTiming();
        }
        const serialize = () => JSON.stringify(Array.from(new FormData(form).entries()));
        const initial = serialize();

        const dirty = () => serialize() !== initial;
        window.addEventListener('beforeunload', event => { if (!allowNavigation && dirty()) { event.preventDefault(); event.returnValue = ''; } });
        form.noValidate = true;
        form.addEventListener('submit', event => {
            const problems = [];
            form.querySelectorAll('input:not([type=hidden]),select,textarea').forEach(field => {
                const error = document.getElementById(`ect-error-${field.name}`);
                field.removeAttribute('aria-invalid');
                if (error) error.textContent = '';
                if (!field.validity.valid) {
                    problems.push([field, field.validationMessage]);
                    field.setAttribute('aria-invalid', 'true');
                    if (error) error.textContent = field.validationMessage;
                }
            });
            if (problems.length) {
                event.preventDefault();
                const list = summary.querySelector('ul'); list.replaceChildren();
                problems.forEach(([field, message]) => { const item = document.createElement('li'); const link = document.createElement('a'); link.href = `#${field.id}`; link.textContent = `${field.labels && field.labels[0] ? field.labels[0].textContent : field.name}: ${message}`; item.append(link); list.append(item); const details = field.closest('details'); if (details) details.open = true; });
                summary.hidden = false; summary.focus();
            } else allowNavigation = true;
        });
        const expandHex = value => {
            const digits = value.startsWith('#') ? value.slice(1) : value;
            if (/^[a-f0-9]{3}$/i.test(digits)) return '#' + Array.from(digits, c => c + c).join('');
            return /^[a-f0-9]{6}$/i.test(digits) ? '#' + digits : '';
        };
        const luminance = value => {
            if (!/^#[a-f0-9]{6}$/i.test(value)) return null;
            const rgb = [1, 3, 5].map(i => parseInt(value.slice(i, i + 2), 16) / 255).map(v => v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4);
            return rgb[0] * 0.2126 + rgb[1] * 0.7152 + rgb[2] * 0.0722;
        };
        const contrast = root.querySelector('#ect-contrast');
        const updateContrast = () => {
            const [bg, dc, lc] = ['bg', 'dc', 'lc'].map(key => luminance(expandHex(form.elements[key].value)));
            if ([bg, dc, lc].includes(null)) { contrast.hidden = true; return; }
            const ratio = value => ((Math.max(bg, value) + 0.05) / (Math.min(bg, value) + 0.05)).toFixed(2);
            contrast.textContent = contrast.dataset.template.replace('{digits}', ratio(dc)).replace('{labels}', ratio(lc)); contrast.hidden = false;
        };
        root.querySelectorAll('[data-ect-picker]').forEach(label => {
            const picker = label.querySelector('input'); const text = document.getElementById(picker.dataset.colorFor);
            const sync = () => { const color = expandHex(text.value); if (/^#[a-f0-9]{6}$/i.test(color)) picker.value = color; updateContrast(); };
            label.hidden = false; sync(); text.addEventListener('input', sync);
            picker.addEventListener('input', () => { text.value = picker.value.toUpperCase(); text.dispatchEvent(new Event('input', { bubbles: true })); });
        });
        const presetBox = root.querySelector('[data-ect-presets]');
        if (presetBox) {
            presetBox.hidden = false;
            const result = presetBox.querySelector('[data-ect-preset-result]');
            presetBox.querySelectorAll('[data-ect-preset]').forEach(button => {
                button.addEventListener('click', () => {
                    ['bg', 'dc', 'lc'].forEach(key => {
                        const field = form.elements[key];
                        if (!field) return;
                        field.value = button.dataset[key];
                        field.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                    const font = form.elements.font;
                    if (font && button.dataset.font) {
                        font.value = button.dataset.font;
                        font.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    result.textContent = result.dataset.applied;
                });
            });
        }
        const custom = form.querySelector('[data-ect-custom-preset-controls]');
        const savedList = form.querySelector('[data-ect-custom-preset-list]');
        const presetKeys = ['bg', 'dc', 'lc', 'font', 'size_digit', 'size_label', 'fixed_width', 'hide_days', 'label_d', 'label_h', 'label_m', 'label_s'];
        if (custom && savedList && typeof window.fetch === 'function') {
            const url = new URL(custom.dataset.url, window.location.href);
            const presetFields = presetKeys.map(key => form.elements[key]);
            if (url.origin === window.location.origin && presetFields.every(field => field && typeof field.dispatchEvent === 'function')) {
                const name = custom.querySelector('#ect-preset-name');
                const save = custom.querySelector('#ect-save-custom-preset');
                const saved = savedList.querySelector('#ect-custom-preset');
                const apply = savedList.querySelector('#ect-apply-custom-preset');
                const remove = savedList.querySelector('#ect-remove-custom-preset');
                const status = form.querySelector('#ect-custom-preset-status');
                const listStatus = savedList.querySelector('[data-ect-custom-preset-list-status]');
                let busy = false;
                const sync = () => {
                    apply.disabled = remove.disabled = busy || !saved.value;
                    save.disabled = busy;
                };
                const show = (message, target) => { target.textContent = message; };
                const edit = async (operation, fields, target, onSuccess) => {
                    if (busy) return;
                    busy = true;
                    sync();
                    show('', target);
                    try {
                        const payload = new URLSearchParams({action: custom.dataset.action, nonce: custom.dataset.nonce, operation, ...fields});
                        const response = await window.fetch(url.href, { method: 'POST', credentials: 'same-origin', redirect: 'error', body: payload });
                        const result = await response.json();
                        if (!result.success || !response.ok) {
                            show(result?.data?.message || custom.dataset.failed, target);
                            return;
                        }
                        onSuccess(result.data);
                        show(result.data.message, target);
                    } catch (error) {
                        show(custom.dataset.failed, target);
                    } finally {
                        busy = false;
                        sync();
                    }
                };
                const create = () => {
                    const value = name.value.trim();
                    if (!value) {
                        show(custom.dataset.nameRequired, status);
                        name.focus();
                        return;
                    }
                    if (typeof window.TextEncoder === 'function' && new window.TextEncoder().encode(value).length > name.maxLength) {
                        show(custom.dataset.nameTooLong, status);
                        name.focus();
                        return;
                    }
                    const settings = {preset_name: value};
                    presetKeys.forEach((key, index) => {
                        const field = presetFields[index];
                        settings[key] = field.type === 'checkbox' ? (field.checked ? '1' : '0') : field.value;
                    });
                    edit('save', settings, status, data => {
                        const option = new Option(data.preset.label, data.id, false, true);
                        option.dataset.settings = JSON.stringify(data.preset.settings);
                        saved.add(option);
                        saved.value = data.id;
                        if (name.value.trim() === value) name.value = '';
                    });
                };
                custom.hidden = savedList.hidden = false;
                save.addEventListener('click', create);
                name.addEventListener('keydown', event => {
                    if (event.key === 'Enter' && !event.isComposing) {
                        event.preventDefault();
                        create();
                    }
                });
                saved.addEventListener('change', () => { sync(); show('', listStatus); });
                apply.addEventListener('click', () => {
                    const option = saved.selectedOptions[0];
                    if (!option?.dataset.settings) return;
                    const settings = JSON.parse(option.dataset.settings);
                    presetKeys.forEach((key, index) => {
                        const field = presetFields[index];
                        if (field.type === 'checkbox') {
                            field.checked = Number(settings[key]) === 1;
                        } else if (key === 'font') {
                            field.value = Array.from(field.options).some(entry => entry.value === settings[key]) ? settings[key] : '';
                        } else {
                            field.value = settings[key];
                        }
                        field.dispatchEvent(new Event('input', { bubbles: true }));
                        field.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    show(presetBox.querySelector('[data-ect-preset-result]').dataset.applied, listStatus);
                });
                remove.addEventListener('click', () => {
                    const option = saved.selectedOptions[0];
                    if (!saved.value || !window.confirm(remove.dataset.confirm)) return;
                    edit('remove', {preset_id: option.value}, listStatus, () => {
                        option.remove();
                        saved.value = '';
                        saved.focus();
                    });
                });
                sync();
            }
        }
        const labelBox = root.querySelector('[data-ect-label-presets]');
        if (labelBox) {
            const language = labelBox.querySelector('#ect-label-language');
            const apply = labelBox.querySelector('#ect-apply-labels');
            const result = labelBox.querySelector('[data-ect-label-result]');
            labelBox.hidden = false;
            language.addEventListener('change', () => { apply.disabled = !language.value; result.textContent = ''; });
            apply.addEventListener('click', () => {
                const option = language.selectedOptions[0];
                if (!option || !option.dataset.labels) return;
                const labels = JSON.parse(option.dataset.labels);
                ['label_d', 'label_h', 'label_m', 'label_s'].forEach(key => {
                    const field = form.elements[key];
                    field.value = labels[key];
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                });
                result.textContent = result.dataset.applied;
                announce(result.textContent);
            });
        }
    }
    const preview = root.querySelector('#ect-preview'), previewError = root.querySelector('#ect-image-error');
    if (preview && previewError) {
        let timeout = setTimeout(() => { previewError.hidden = false; },10000);
        const ping = () => preview.contentWindow && preview.contentWindow.postMessage({type:'ecd-frame-ping'},'*');
        preview.addEventListener('load',ping); ping();
        window.addEventListener('message', event => {
            if (event.source === preview.contentWindow && event.data && event.data.type === 'ecd-frame-status' && typeof event.data.ready === 'boolean') {
                clearTimeout(timeout); previewError.hidden = event.data.ready;
            }
        });
    }
    root.querySelectorAll('[data-ect-copy]').forEach(button => {
        const code = document.getElementById(button.dataset.ectCopy);
        const result = document.getElementById(`${button.dataset.ectCopy}-result`);
        if (!code || !result) return;
        button.hidden = false;
        button.addEventListener('click', async () => {
            try {
                if (!navigator.clipboard || !window.isSecureContext) throw new Error('manual');
                await navigator.clipboard.writeText(code.value);
                result.textContent = button.dataset.success;
                code.dispatchEvent(new Event('tickloom:embed-copied', {bubbles: true}));
            }
            catch (_) { code.focus(); code.select(); result.textContent = button.dataset.fallback; }
            announce(result.textContent);
        });
    });
    const deletion = root.querySelector('#ect-delete'); const dialog = root.querySelector('#ect-delete-dialog');
    if (deletion && dialog && typeof dialog.showModal === 'function') {
        let trigger;
        deletion.addEventListener('submit', event => { event.preventDefault(); trigger = document.activeElement; dialog.showModal(); root.querySelector('#ect-delete-cancel').focus(); });
        root.querySelector('#ect-delete-cancel').addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => { if (trigger) trigger.focus(); });
        root.querySelector('#ect-delete-confirm').addEventListener('click', () => { if (deletion.checkValidity()) { allowNavigation = true; dialog.close(); HTMLFormElement.prototype.submit.call(deletion); } });
    }
})();

/* Do not redisplay an already consumed card when the browser restores an old page. */
window.addEventListener('pageshow', event => {
    const card = event.persisted && document.querySelector('[data-tickloom-review-card]');
    if (card) card.hidden = true;
});

/* A copied embed is a local admin action, not a front-end tracking event. */
(() => {
    'use strict';
    const embed = document.getElementById('ect-embed');
    const marker = embed?.querySelector('[data-tickloom-review-embed]');
    if (!marker || typeof window.fetch !== 'function') return;
    const endpoint = new URL(marker.dataset.url, window.location.href);
    if (endpoint.origin !== window.location.origin) return;

    let pending = false;
    let saved = false;
    async function record() {
        if (pending || saved) return;
        pending = true;
        const {action, timer, nonce} = marker.dataset;
        const body = new URLSearchParams({action, timer, nonce});
        try {
            const response = await window.fetch(endpoint.href, {method: 'POST', credentials: 'same-origin', redirect: 'error', keepalive: true, body});
            saved = response.ok && (await response.json()).success === true;
        } catch { /* Copying must still work when the local preference cannot be recorded. */ }
        finally { pending = false; }
    }

    embed.addEventListener('tickloom:embed-copied', record);
    embed.addEventListener('copy', event => {
        const field = event.target;
        if (event.isTrusted && field instanceof HTMLTextAreaElement && field.readOnly && field.value &&
            field.selectionStart === 0 && field.selectionEnd === field.value.length) record();
    });
})();
