<?php
/** Included by the isolated harness; browser tests cover the actual WordPress route. */
$review_key = 'tickloom_ect_review_prompt';
$bars_review_key = 'tickloom_pb_review_prompt';
$test_filters['tickloom_review_prompt_plugins'] = array(
    array( Email_Countdown_Timer_Admin_Suite::class, 'register_review_plugin' ),
    static fn ( $plugins ) => $plugins + array( 'tickloom-notification-promo-bars' => true ),
);

$previous_post = $_POST;
$previous_method = $_SERVER['REQUEST_METHOD'];
$submit_review = static function ( $choice ): string {
    $_POST = array( 'review_choice' => $choice );
    try { Email_Countdown_Timer_Admin_Suite::review_response(); }
    catch ( ECD_Test_Stop $stop ) { return $stop->getMessage(); }
    throw new RuntimeException( 'Review form returned without a response' );
};
$render_review = static function (): string {
    ob_start();
    Email_Countdown_Timer_Admin_Suite::review();
    return ob_get_clean();
};
Email_Countdown_Timer_Admin_Suite::enqueue_review();
ok( str_contains( $render_review(), '☆☆☆☆☆' ) && isset( $scripts[$review_key] ), 'review invite is available on an eligible admin screen' );
$test_network_admin = true;
ok( $render_review() === '', 'network-wide WordPress management does not show a site notice' );
$test_network_admin = false;

$admin = false;
ok( $render_review() === '' && str_starts_with( $submit_review( 'later' ), 'die:' ), 'editor or visitor cannot use the review endpoint' );
$admin = true;
$_SERVER['REQUEST_METHOD'] = 'GET';
ok( str_starts_with( $submit_review( 'later' ), 'die:' ), 'GET does not write a preference' );
$_SERVER['REQUEST_METHOD'] = 'POST';
$nonce = false;
ok( $submit_review( 'later' ) === 'nonce' && false === get_user_option( $review_key, 1 ), 'invalid nonce prevents a preference write' );
$nonce = true;
ok( str_starts_with( $submit_review( array( 'later' ) ), 'die:' ) && false === get_user_option( $review_key, 1 ), 'an invalid choice does not write a preference' );
$redirect = 'redirect:https://example.test/wp-admin/admin.php?page=tickloom-timers';
foreach ( array( 'later', 'already', 'close' ) as $choice ) {
    $before = time();
    ok( $submit_review( $choice ) === $redirect, 'native form stores a snooze for ' . $choice );
    $until = (int) get_user_option( $review_key, 1 );
    ok( $until >= $before + 30 * DAY_IN_SECONDS && $until <= time() + 30 * DAY_IN_SECONDS && $render_review() === '', 'choice hides the notice for 30 days: ' . $choice );
    update_user_option( 1, $review_key, (string) ( time() - 1 ) );
    ok( str_contains( $render_review(), 'Remind me later' ), 'elapsed snooze restores all actions' );
}
update_user_option( 1, $bars_review_key, (string) ( time() + 60 ) );
ok( $render_review() === '', 'a companion snooze suppresses the Countdown notice across the suite' );
$test_current_user_id = 2;
ok( str_contains( $render_review(), 'Rate plugin' ), 'snoozing is isolated to the current user' );
$test_current_user_id = 1;
update_user_option( 1, $bars_review_key, (string) time() );
ok( str_contains( $render_review(), 'Already rated' ), 'a companion snooze expires at its exact threshold' );
ok( $submit_review( 'rate' ) === $redirect && str_starts_with( get_user_option( $review_key, 1 ), 'dismissed:' ), 'the rating link preserves retirement and allows the suite an additional quiet window' );
ok( $submit_review( 'later' ) === $redirect && $render_review() === '', 'a stale snooze does not restore a retired reminder' );
unset( $test_filters['tickloom_review_prompt_plugins'], $test_network_admin );
unset( $test_current_user_id, $test_user_options );
$_POST = $previous_post;
$_SERVER['REQUEST_METHOD'] = $previous_method;
