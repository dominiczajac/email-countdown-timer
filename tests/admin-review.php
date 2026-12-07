<?php
/** Included by the isolated harness; browser tests cover the actual WordPress route. */
$review_key = 'tickloom_ect_review_prompt';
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
ok( str_contains( $render_review(), '☆☆☆☆☆' ) && isset( $scripts[$review_key] ), 'review invite is available on an eligible admin screen' );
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
$before = time();
ok( $submit_review( 'later' ) === 'redirect:https://example.test/wp-admin/admin.php?page=tickloom-timers', 'the native form saves the preference and redirects to the plugin' );
$until = (int) get_user_option( $review_key, 1 );
ok( $until >= $before + 30 * DAY_IN_SECONDS && $until <= time() + 30 * DAY_IN_SECONDS && $render_review() === '', 'snooze hides the card for 30 days' );
$test_current_user_id = 2;
ok( str_contains( $render_review(), 'Rate plugin' ), 'snoozing is isolated to the current user' );
$test_current_user_id = 1;
update_user_option( 1, $review_key, (string) ( time() - 1 ) );
ok( str_contains( $render_review(), 'Maybe later' ), 'a past deadline restores the card' );
ok( $submit_review( 'rate' ) === 'redirect:https://example.test/wp-admin/admin.php?page=tickloom-timers' && 'dismissed' === get_user_option( $review_key, 1 ), 'following the rating link retires the reminder without recording a rating' );
ok( $submit_review( 'later' ) === 'redirect:https://example.test/wp-admin/admin.php?page=tickloom-timers' && $render_review() === '', 'a stale snooze does not restore a retired reminder' );
unset( $test_current_user_id, $test_user_options );
$_POST = $previous_post;
$_SERVER['REQUEST_METHOD'] = $previous_method;
