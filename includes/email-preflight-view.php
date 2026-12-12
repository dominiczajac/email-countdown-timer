<?php
/** Administrator view for the saved timer's preflight and Sendy example. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
$email_countdown_timer_destination = home_url( '/' );
$email_countdown_timer_sendy_html = '<p><a href="' . esc_url( $email_countdown_timer_destination ) . '">' . $email_countdown_timer_email_html
    . '</a></p>' . "\n" . '<p>' . esc_html( sprintf(
        /* translators: %s: saved campaign deadline in the campaign time zone and UTC. */
        __( 'Offer ends: %s', 'tickloom-countdown-timers' ),
        $email_countdown_timer_deadline
    ) ) . '</p>';
?>
<details class="ect-disclosure" data-ect-image-test data-ect-email-probe>
    <summary><strong><?php esc_html_e( 'Check email timer before sending', 'tickloom-countdown-timers' ); ?></strong></summary>
    <p><?php esc_html_e( 'Test the saved HTTPS image from this browser without login cookies. This checks the origin response, GIF frames and cache headers. It cannot verify delivery or force an inbox to fetch a new image.', 'tickloom-countdown-timers' ); ?></p>
    <button type="button" class="button" hidden
        data-ect-image-url="<?php echo esc_url( $email_countdown_timer_image_url ); ?>"
        data-loading="<?php esc_attr_e( 'Testing the email image…', 'tickloom-countdown-timers' ); ?>"
        data-success="<?php esc_attr_e( 'The server delivered an animated GIF. Your email client may still cache it or show a single frame.', 'tickloom-countdown-timers' ); ?>"
        data-static="<?php esc_attr_e( 'The server delivered a static image. Check whether the timer ended, or whether Imagick with GIF support, render locking or the CDN is limiting animation.', 'tickloom-countdown-timers' ); ?>"
        data-before-send="<?php esc_attr_e( 'The server delivered the scheduled snapshot. Test again after the configured send time to confirm GIF animation.', 'tickloom-countdown-timers' ); ?>"
        data-cache-warning="<?php esc_attr_e( 'Review the cache headers. Bypass CDN and page caching for the image URL and preserve its query string.', 'tickloom-countdown-timers' ); ?>"
        data-failure="<?php esc_attr_e( 'The email image check failed.', 'tickloom-countdown-timers' ); ?>"
        data-target="<?php esc_attr_e( 'Use a public HTTPS domain in the WordPress Site Address before sending.', 'tickloom-countdown-timers' ); ?>"
        data-timeout="<?php esc_attr_e( 'The request exceeded 15 seconds. Check hosting capacity and retry.', 'tickloom-countdown-timers' ); ?>"
        data-network="<?php esc_attr_e( 'The browser could not read the image. Check TLS, redirects, the firewall and CORS if WordPress uses a separate image host.', 'tickloom-countdown-timers' ); ?>"
        data-http="<?php esc_attr_e( 'The server returned an HTTP error. Check the status shown below, the public image and the host diagnostics.', 'tickloom-countdown-timers' ); ?>"
        data-mime="<?php esc_attr_e( 'The response is not an image. Check for a cached page, login page or firewall challenge.', 'tickloom-countdown-timers' ); ?>"
        data-decode="<?php esc_attr_e( 'The browser could not decode the image. Check GD, animation and CDN image conversion.', 'tickloom-countdown-timers' ); ?>"
        data-pixel="<?php esc_attr_e( 'The response was an error pixel. Check the saved timer and server diagnostics.', 'tickloom-countdown-timers' ); ?>"
        data-size="<?php esc_attr_e( 'The image exceeded the diagnostic download limit. Try a smaller timer design.', 'tickloom-countdown-timers' ); ?>"><?php esc_html_e( 'Test email image', 'tickloom-countdown-timers' ); ?></button>
    <p data-ect-image-result role="status"></p>
    <p class="description" data-ect-image-headers></p>
    <img hidden alt="<?php esc_attr_e( 'Result of the anonymous email image test', 'tickloom-countdown-timers' ); ?>" style="max-width:100%;height:auto;" referrerpolicy="no-referrer">
    <p><a href="<?php echo esc_url( Email_Countdown_Timer_Status::url() ); ?>"><?php esc_html_e( 'Open GD, Imagick, font and database lock checks', 'tickloom-countdown-timers' ); ?></a></p>
    <h5><?php esc_html_e( 'Sendy test email', 'tickloom-countdown-timers' ); ?></h5>
    <label for="ect-email-destination"><?php esc_html_e( 'Link destination for the test timer', 'tickloom-countdown-timers' ); ?></label>
    <input id="ect-email-destination" class="widefat" type="url" aria-describedby="ect-email-destination-error" value="<?php echo esc_attr( $email_countdown_timer_destination ); ?>" data-ect-email-destination data-invalid="<?php esc_attr_e( 'Enter a complete HTTP or HTTPS destination.', 'tickloom-countdown-timers' ); ?>">
    <p id="ect-email-destination-error" class="description" role="status"></p>
    <label for="ect-sendy-html"><?php esc_html_e( 'Sendy test HTML', 'tickloom-countdown-timers' ); ?></label>
    <template data-ect-sendy-template><?php echo $email_countdown_timer_sendy_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- All interpolated URLs, attributes and text are escaped when constructing the snippet. ?></template>
    <textarea id="ect-sendy-html" rows="7" readonly data-ect-sendy-html><?php echo esc_textarea( $email_countdown_timer_sendy_html ); ?></textarea>
    <button type="button" class="button" data-ect-copy="ect-sendy-html" hidden data-success="<?php esc_attr_e( 'Copied to clipboard.', 'tickloom-countdown-timers' ); ?>" data-fallback="<?php esc_attr_e( 'Select and copy manually.', 'tickloom-countdown-timers' ); ?>"><?php esc_html_e( 'Copy Sendy test HTML', 'tickloom-countdown-timers' ); ?></button>
    <p id="ect-sendy-html-result" class="description" role="status"></p>
    <ol>
        <li><?php esc_html_e( 'Create a campaign in Sendy and paste the HTML into its source editor. Leave the image hosted on your site.', 'tickloom-countdown-timers' ); ?></li>
        <li><?php esc_html_e( 'Send only to a test list you control. Check opening, the click destination and the visible deadline in Gmail, Outlook and Apple Mail.', 'tickloom-countdown-timers' ); ?></li>
        <li><?php esc_html_e( 'If this browser plays the GIF but an inbox does not, review the client’s image or animation settings. The visible deadline still works with images disabled.', 'tickloom-countdown-timers' ); ?></li>
    </ol>
</details>
