<?php
/** Static administrator guide. It does not run diagnostics or contact external services. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'manage_options' ) ) { return; }
?>
<section id="ect-troubleshooting" aria-labelledby="ect-troubleshooting-title">
    <h2 id="ect-troubleshooting-title"><?php esc_html_e( 'Troubleshooting', 'tickloom-countdown-timers' ); ?></h2>
    <p><?php esc_html_e( 'Use this guide to narrow down why a countdown is missing, static, or showing the wrong time. Opening this tab does not run checks or change settings.', 'tickloom-countdown-timers' ); ?></p>

    <section class="ect-card" aria-labelledby="ect-troubleshooting-start">
        <h3 id="ect-troubleshooting-start"><?php esc_html_e( 'Start here', 'tickloom-countdown-timers' ); ?></h3>
        <ol>
            <li><?php esc_html_e( 'Check that you saved the intended timer, its schedule, and its time zone. Fixed timers stop when their deadline passes. An evergreen timer starts separately in each browser when storage is available.', 'tickloom-countdown-timers' ); ?></li>
            <li><?php esc_html_e( 'For a website issue, open the exact page in a private window while logged out. For email or an external iframe, copy the matching embed from the timer editor and open its public URL directly as a separate test.', 'tickloom-countdown-timers' ); ?></li>
            <li><?php esc_html_e( 'Compare live website text, image, and iframe output separately. Live text ticks in the page. A GIF plays in the viewer. An iframe runs as a standalone web page. A static image is not expected to animate.', 'tickloom-countdown-timers' ); ?></li>
            <li><?php esc_html_e( 'After a change, clear one affected cache layer at a time and repeat the same test. Start with the page or optimized assets, then check host and CDN caches if needed.', 'tickloom-countdown-timers' ); ?></li>
        </ol>
    </section>

    <section class="ect-card" aria-labelledby="ect-troubleshooting-server">
        <h3 id="ect-troubleshooting-server"><?php esc_html_e( 'Server and WordPress', 'tickloom-countdown-timers' ); ?></h3>
        <p><?php esc_html_e( 'In WordPress Tools → Site Health, check the PHP version used by the website. Use Local checks on this screen for GD, FreeType, Imagick, database locking and the selected timer font. GD generates images, FreeType renders scalable local fonts, and Imagick with GIF support is required for animated email GIFs. Live website text does not require Imagick.', 'tickloom-countdown-timers' ); ?></p>
        <p><a href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>"><?php esc_html_e( 'Open WordPress Site Health', 'tickloom-countdown-timers' ); ?></a> · <a href="<?php echo esc_url( Email_Countdown_Timer_Status::url() ); ?>"><?php esc_html_e( 'Open Local checks', 'tickloom-countdown-timers' ); ?></a></p>
        <p><?php esc_html_e( 'Open the image or iframe URL in a private window and check the response in your browser’s Network panel. For 403 or an HTML challenge, ask your host about the firewall or access policy for that exact public URL. For 404, check the saved timer and the complete generated URL. For repeated 5xx responses, check the host’s error log and discuss PHP or resource limits with your host. Avoid disabling protection across the site.', 'tickloom-countdown-timers' ); ?></p>
    </section>

    <section class="ect-card" aria-labelledby="ect-troubleshooting-cache-plugins">
        <h3 id="ect-troubleshooting-cache-plugins"><?php esc_html_e( 'WP Rocket, FlyingPress, and LiteSpeed Cache', 'tickloom-countdown-timers' ); ?></h3>
        <p><?php esc_html_e( 'Keep caching and optimization enabled unless a test isolates the issue. If a timer starts only after clicking or scrolling, test the delay or defer setting on staging, then exclude only the affected script using its actual installed URL.', 'tickloom-countdown-timers' ); ?></p>
        <ul>
            <li><code>assets/live-countdown.js</code> — <?php esc_html_e( 'Live website text that does not start ticking.', 'tickloom-countdown-timers' ); ?></li>
            <li><code>assets/countdown.js</code> — <?php esc_html_e( 'A website image that does not refresh on returning to a browser tab. This script does not start the GIF animation.', 'tickloom-countdown-timers' ); ?></li>
            <li><code>assets/frame.js</code> — <?php esc_html_e( 'The standalone iframe countdown if the frame itself is being optimized.', 'tickloom-countdown-timers' ); ?></li>
        </ul>
        <p><?php esc_html_e( 'If lazy-load is the confirmed cause of a missing website image, exclude only the countdown image by its class.', 'tickloom-countdown-timers' ); ?> <code>email-countdown-timer-image</code></p>
        <p><a href="<?php echo esc_url( 'https://docs.wp-rocket.me/article/1349-delay-javascript-execution' ); ?>"><?php esc_html_e( 'WP Rocket script settings', 'tickloom-countdown-timers' ); ?></a> · <a href="<?php echo esc_url( 'https://docs.flyingpress.com/en/articles/11406701-delay-all-javascript' ); ?>"><?php esc_html_e( 'FlyingPress script settings', 'tickloom-countdown-timers' ); ?></a> · <a href="<?php echo esc_url( 'https://docs.litespeedtech.com/lscache/lscwp/pageopt/' ); ?>"><?php esc_html_e( 'LiteSpeed Cache page optimization', 'tickloom-countdown-timers' ); ?></a></p>
    </section>

    <section class="ect-card" aria-labelledby="ect-troubleshooting-cdn">
        <h3 id="ect-troubleshooting-cdn"><?php esc_html_e( 'Cloudflare and other CDNs', 'tickloom-countdown-timers' ); ?></h3>
        <p><?php esc_html_e( 'If an edge rule overrides the plugin’s response headers, bypass the cache only for the actual countdown host and path when the indicated query parameter matches exactly. Preserve the full query string, including the timer ID and mode. Do not ignore these parameters, convert animated images, or bypass the entire homepage.', 'tickloom-countdown-timers' ); ?> <code>ecd_action=render</code> · <code>ecd_action=frame</code></p>
        <p><?php esc_html_e( 'Email and animated render modes should return HTTP 200 with a GIF, not HTML. Static mode can return PNG or WebP. The standalone frame intentionally returns HTML. If Cloudflare is proxying the request, DYNAMIC or BYPASS is consistent with bypass. A stale HIT suggests an override. A single MISS is not proof of bypass.', 'tickloom-countdown-timers' ); ?></p>
        <p><a href="<?php echo esc_url( 'https://github.com/dominiczajac/email-countdown-timer/blob/main/docs/wiki/Optimization-Compatibility.md#vendor-references' ); ?>"><?php esc_html_e( 'Cloudflare cache documentation references', 'tickloom-countdown-timers' ); ?></a></p>
    </section>

    <section class="ect-card" aria-labelledby="ect-troubleshooting-email">
        <h3 id="ect-troubleshooting-email"><?php esc_html_e( 'Email and Outlook', 'tickloom-countdown-timers' ); ?></h3>
        <p><?php esc_html_e( 'Use the email image embed and test its public HTTPS URL without logging in. A valid GIF can still contain only one frame. Confirm that it animates in a browser before testing a fresh message in your actual sender and email clients.', 'tickloom-countdown-timers' ); ?></p>
        <p><?php esc_html_e( 'Classic desktop Outlook may show the first frame or require the reader to play it. Other clients can block remote images or fetch them through a proxy that serves a cached copy. WordPress cannot force playback or refresh an already-delivered message. Include the deadline in the message text when the offer depends on it.', 'tickloom-countdown-timers' ); ?></p>
    </section>
</section>
