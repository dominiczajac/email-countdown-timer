<?php
/** Static guardrail, not a complete information-flow/security audit. */
if (PHP_SAPI !== 'cli') exit(1);
$root=dirname(__DIR__);
$files=array_merge(glob($root.'/includes/*.php'),[$root.'/email-countdown-timer.php',$root.'/uninstall.php']);
$deny=['setcookie','setrawcookie','session_start','wp_remote_get','wp_remote_post','wp_remote_request','wp_safe_remote_get','wp_safe_remote_post','curl_exec','fsockopen','stream_socket_client','mail','wp_mail','error_log','file_put_contents','fwrite','update_user_meta','add_user_meta','get_current_user_id','update_user_option'];
foreach ($files as $file) {
    $tokens=token_get_all(file_get_contents($file));
    foreach($tokens as $token) {
        if (!is_array($token)) continue;
        // Reviewed exception: exactly this fixed-content local rule writer. No
        // visitor data or logging is accepted by the installer; do not allow other fwrite calls.
        if ($token[0]===T_STRING && strtolower($token[1])==='fwrite'
            && basename($file)==='class-email-countdown-timer-font-access.php'
            && trim(file($file)[$token[2]-1])==='$written = fwrite( $stream, $content );') continue;
        // Reviewed administrator-only preference, not visitor or campaign data.
        if ($token[0]===T_STRING && in_array(strtolower($token[1]), ['get_current_user_id', 'update_user_option'], true)
            && basename($file)==='admin-suite.php' && in_array(trim(file($file)[$token[2]-1]), [
                '$user = get_current_user_id();',
                '$saved = $next === $previous || update_user_option( $user, self::REVIEW_PROMPT, $next );',
            ], true)) continue;
        if ($token[0]===T_STRING && in_array(strtolower($token[1]),$deny,true)) throw new RuntimeException('Privacy-sensitive API needs review: '.basename($file).':'.$token[2]);
        if ($token[0]===T_VARIABLE && $token[1]==='$_COOKIE') throw new RuntimeException('Cookie access needs review');
        if ($token[0]===T_CONSTANT_ENCAPSED_STRING && in_array(trim($token[1],"\"'"),['REMOTE_ADDR','HTTP_USER_AGENT','HTTP_REFERER'],true)) throw new RuntimeException('Visitor metadata access needs review');
    }
}
foreach (glob($root.'/assets/*.js') as $file) {
    $code = file_get_contents($file);
    // Reviewed editor-only exception: explicit POST to core admin-ajax, carrying
    // a context-bound nonce. Server rechecks edit capability and returns <=250 IDs.
    // Keep all other calls under the guard.
    if (basename($file) === 'block-editor.js') {
        $call = 'return window.fetch(config.url, {';
        $offset = strpos($code, $call);
        if (false !== $offset) $code = substr_replace($code, 'return reviewed_editor_request(config.url, {', $offset, strlen($call));
    }
    if (basename($file) === 'status.js') {
        // Explicit administrator image test; fixed public route, omitted credentials.
        $call = "return window.fetch(url.href, { credentials: 'omit', cache: 'no-store', redirect: email ? 'error' : 'follow', referrerPolicy: 'no-referrer', signal: controller.signal });";
        $offset = strpos($code, $call);
        if (false !== $offset) $code = substr_replace($code, 'return reviewed_admin_image_test();', $offset, strlen($call));
    }
    if (basename($file) === 'woo-sale.js') {
        // The configured same-origin product route returns public dates only, with no cookies.
        $call = "fetch(url, { credentials: 'omit', cache: 'no-store', redirect: 'error',";
        $offset = strpos($code, $call);
        if (false !== $offset) $code = substr_replace($code, 'reviewed_public_sale_request(', $offset, strlen($call));
    }
    if (basename($file) === 'live-countdown.js') {
        // Evergreen stores one numeric, per-timer deadline. A recurring timer's
        // explicit same-origin lookup omits credentials and does not send the deadline.
        foreach ([
            'localStorage.getItem(storageKey)',
            'localStorage.setItem(storageKey, String(now + duration))',
            "fetch(url.href, { method: 'HEAD', credentials: 'omit', cache: 'no-store', redirect: 'error', referrerPolicy: 'no-referrer', signal })"
        ] as $call) {
            $offset = strpos($code, $call);
            if (false !== $offset) $code = substr_replace($code, 'timing_api()', $offset, strlen($call));
        }
    }
    if (basename($file) === 'admin-review.js') {
        // Explicit click POST to the WordPress admin form action, protected by a nonce.
        $call = "fetch(endpoint, {method: 'POST', credentials: 'same-origin', body: data})";
        $offset = strpos($code, $call);
        if (false !== $offset) $code = substr_replace($code, 'reviewed_admin_preference()', $offset, strlen($call));
    }
    if (basename($file) === 'admin.js') {
        // Explicit admin interaction, only same-origin checked, nonce-gated preset data.
        $call = "window.fetch(url.href, { method: 'POST', credentials: 'same-origin', redirect: 'error', body: payload })";
        $offset = strpos($code, $call);
        if (false !== $offset) $code = substr_replace($code, 'reviewed_preset_save()', $offset, strlen($call));
    }
    if (preg_match('/\b(localStorage|sessionStorage|indexedDB|sendBeacon|XMLHttpRequest|WebSocket)\b|document\.cookie|\bfetch\s*\(/',$code)) throw new RuntimeException('Client persistence or network API needs review');
}
echo 'PASS privacy-sensitive API guardrail for '.count($files)." runtime PHP files and local JS; not a GDPR or security certification\n";
