"""Fail on newly introduced tracking/network primitives in shipped sources.
This regression tripwire complements review, not a complete security/data-flow audit.
"""
from pathlib import Path
import re
root = Path(__file__).resolve().parents[1]
php = [root / 'email-countdown-timer.php', root / 'uninstall.php', *sorted((root / 'includes').glob('*.php'))]
js = sorted((root / 'assets').glob('*.js'))
for path in php:
    code = path.read_text()
    for pattern in [r'\$_(?:COOKIE|SESSION|REQUEST)\b', r"\$_SERVER\s*\[\s*['\"](?:REMOTE_ADDR|HTTP_USER_AGENT|HTTP_REFERER|HTTP_X_FORWARDED_FOR)", r'\b(?:wp_remote_\w+|wp_safe_remote_\w+|curl_exec|fsockopen|stream_socket_client|setcookie|setrawcookie|session_start|wp_mail|eval|shell_exec|exec|system|passthru)\s*\(']:
        assert not re.search(pattern, code), f'Privacy/security contract requires explicit review: {path.name}: {pattern}'
for path in js:
    code = path.read_text()
    # Same reviewed exception as privacy-audit.php: a manual, nonce-protected
    # editor catalog refresh. No visitor request, persistence or external host.
    if path.name == 'block-editor.js':
        code = code.replace('return window.fetch(config.url, {', 'return reviewed_editor_request(config.url, {', 1)
    if path.name == 'status.js':
        # Explicit administrator image test of the existing public route, no cookies.
        code = code.replace("return window.fetch(url.href, { credentials: 'omit', cache: 'no-store', referrerPolicy: 'no-referrer', signal: controller.signal });", 'return reviewed_admin_image_test();', 1)
    if path.name == 'woo-sale.js':
        # Opted-in product page, same-origin and anonymous lookups of sale dates only.
        code = code.replace("fetch(url, { credentials: 'omit', cache: 'no-store', redirect: 'error',", 'reviewed_public_sale_request(', 1)
    if path.name == 'live-countdown.js':
        # Optional local deadline and a shared same-origin timing lookup with no credentials.
        for call in (
            'localStorage.getItem(storageKey)',
            'localStorage.setItem(storageKey, String(now + duration))',
            "fetch(url.href, { method: 'HEAD', credentials: 'omit', cache: 'no-store', redirect: 'error', referrerPolicy: 'no-referrer', signal })",
        ):
            code = code.replace(call, 'timing_api()', 1)
    if path.name == 'admin.js':
        # Explicit copy of a saved embed, using only an authenticated, same-origin admin nonce.
        code = code.replace("typeof window.fetch !== 'function'", 'missing_admin_embed_api', 1)
        code = code.replace("window.fetch(endpoint.href, {method: 'POST', credentials: 'same-origin', redirect: 'error', keepalive: true, body})", 'reviewed_admin_embed_use()', 1)
        # Explicit admin interaction sends only appearance and labels to the same-origin, nonce-gated handler.
        code = code.replace("typeof window.fetch === 'function'", 'named_preset_request_available()', 1)
        code = code.replace("window.fetch(url.href, { method: 'POST', credentials: 'same-origin', redirect: 'error', body: payload })", 'reviewed_preset_save()', 1)
    for pattern in [r'\b(?:fetch|XMLHttpRequest|WebSocket|EventSource|sendBeacon|eval)\b', r'\b(?:localStorage|sessionStorage|indexedDB)\b', r'document\s*\.\s*cookie', r'navigator\s*\.\s*(?:userAgent|geolocation|hardwareConcurrency|deviceMemory)']:
        assert not re.search(pattern, code), f'New browser data/network API requires review: {path.name}'
print(f'PASS privacy source tripwire: {len(php)} PHP and {len(js)} JavaScript runtime files')
