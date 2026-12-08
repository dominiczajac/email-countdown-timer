<?php
/** Suggested text only; no published page, visitor data or external request. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Email_Countdown_Timer_Privacy {
    public static function suggest(): void {
        if ( ! function_exists( 'wp_add_privacy_policy_content' ) || ! is_admin() ) {
            return;
        }
        $content = '<p class="privacy-policy-tutorial">' . esc_html__( 'Review this suggestion against your hosting, email and optimization services. Add their actual logging, retention and processor details. Do not put personal data or recipient identifiers in public timer fields or image URLs.', 'tickloom-countdown-timers' ) . '</p>'
            . '<p>' . esc_html__( 'We serve countdown images from our WordPress server. The countdown plugin does not set tracking cookies, count individual views or email opens, profile visitors, or send telemetry to its developer. It stores administrator-entered timer settings and temporary shared image caches locally.', 'tickloom-countdown-timers' ) . '</p>'
            . '<p>' . esc_html__( 'The optional review reminder stores only a dismissal or snooze date for the current site administrator in WordPress. It does not record an actual rating or send this preference to WordPress.org. Opt-in uninstall cleanup removes the reminder setting.', 'tickloom-countdown-timers' ) . '</p>'
            . '<p>' . esc_html__( 'If we use an evergreen timer on our website, your browser stores its deadline on this site so that it does not restart when you return. The deadline is not sent to us. Clearing site data removes it.', 'tickloom-countdown-timers' ) . '</p>'
            . '<p>' . esc_html__( 'If we enable the optional analytics data layer, website timers add view, linked-timer click and live-timer completion events with the timer ID to the page. The plugin does not load analytics or send these events to Google. A site-installed tag manager may send them to third parties, subject to our consent configuration. Email images cannot push browser data layer events.', 'tickloom-countdown-timers' ) . '</p>'
            . '<p>' . esc_html__( 'Delivering an image requires an HTTP request. Our hosting, email-image proxies and other services may process connection data under their own logging and retention policies. Local fonts are read on the server; this plugin does not contact Google Fonts.', 'tickloom-countdown-timers' ) . '</p>';
        wp_add_privacy_policy_content( 'Tickloom Countdown Timers', $content );
    }
}
