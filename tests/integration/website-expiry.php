<?php
/** Website offer boundaries against WordPress's real HTML API and KSES filters. */
if ( PHP_SAPI !== 'cli' || getenv( 'ECD_INTEGRATION_DISPOSABLE' ) !== '1' || wp_get_environment_type() !== 'local' || is_admin() ) {
    exit( 1 );
}
require_once EMAIL_COUNTDOWN_TIMER_DIR . "includes/class-email-countdown-timer-website.php";
$expired = '2000-01-01T10:00:00';
$first = gmdate( 'Y-m-d\TH:i:s', time() + DAY_IN_SECONDS );
$last = gmdate( 'Y-m-d\TH:i:s', time() + WEEK_IN_SECONDS );
$offer = array( 'deadline' => $expired, 'tz' => 'UTC', 'website_hide_expired' => 1,
    'website_prefix' => '<strong>Before</strong>', 'website_suffix' => 'After' );
$wrap = static fn( array $settings ) => Email_Countdown_Timer_Website::wrap( 'Timer', $settings + $offer );
foreach ( array(
    array(),
    array( 'deadline' => 'invalid' ),
    array( 'schedule_mode' => 'dates', 'deadline_list' => $expired ),
    array( 'schedule_mode' => 'sent', 'duration_minutes' => 10 ),
) as $settings ) {
    if ( '' !== $wrap( $settings ) ) {
        throw new RuntimeException( 'Expired or invalid offer still visible.' );
    }
}
foreach ( array(
    array( 'deadline' => $last ),
    array( 'schedule_mode' => 'dates', 'deadline_list' => "$last, $expired, $first" ),
    array( 'schedule_mode' => 'sent', 'deadline' => $first, 'duration_minutes' => 8640 ),
) as $settings ) {
    if ( ! str_contains( $wrap( $settings ), 'data-ecd-hide-at="' . strtotime( $last . 'Z' ) . '"' ) ) {
        throw new RuntimeException( 'Website timer must hide only at its final deadline.' );
    }
}
foreach ( array( array( 'website_hide_expired' => 0 ), array( 'schedule_mode' => 'repeat' ), array( 'schedule_mode' => 'shipping' ) ) as $settings ) {
    $html = $wrap( $settings );
    if ( ! str_contains( $html, '<strong>Before</strong>' ) || ! str_contains( $html, 'After' ) || str_contains( $html, 'data-ecd-hide' ) ) {
        throw new RuntimeException( 'The existing timer presentation should be retained.' );
    }
}
if ( ! str_contains( $wrap( array( 'schedule_mode' => 'evergreen' ) ), 'data-ecd-hide-evergreen' ) ) {
    throw new RuntimeException( 'Evergreen must follow the browser deadline.' );
}
$uploads = trailingslashit( wp_get_upload_dir()['baseurl'] );
$html = Email_Countdown_Timer_Website::text_html( '<img src="' . $uploads . 'sale.png" onerror="bad"><img src="https://outside.invalid/sale.png"><img src="' . $uploads . '%2e%2e/private.png">' );
if ( ! str_contains( $html, $uploads . 'sale.png' ) || substr_count( $html, 'src=' ) !== 1 || str_contains( $html, 'onerror' ) ) {
    throw new RuntimeException( 'Website copy should retain only safe local upload sources.' );
}
echo "PASS website offer expiry and local Media Library checks\n";
