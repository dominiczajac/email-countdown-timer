<?php
/** Controller tests called by the review-state harness. */
if ( PHP_SAPI !== 'cli' || ! function_exists( 'reset_review' ) ) { exit( 1 ); }

final class Review_Test_Response extends RuntimeException {}
final class Email_Countdown_Timer_Config {
    public static function request_id( $value, bool $canonical ): string {
        expect( $canonical, 'the embed endpoint requires a canonical ID' );
        return is_string( $value ) && preg_match( '/^[a-z0-9-]+$/D', $value ) ? $value : '';
    }
}
function current_user_can( $cap ): bool { return 'manage_options' === $cap && $GLOBALS['review_admin']; }
function is_network_admin(): bool { return $GLOBALS['review_network']; }
function is_user_admin(): bool { return $GLOBALS['review_user_admin']; }
function sanitize_key( $text ): string { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $text ) ); }
function sanitize_text_field( $text ): string { return trim( strip_tags( $text ) ); }
function wp_unslash( $text ): string { return stripslashes( $text ); }
function wp_die( $text, $title, $args ): void { throw new Review_Test_Response( 'die:' . $args['response'] ); }
function wp_send_json_error( $data, $status ): void { throw new Review_Test_Response( 'json-error:' . $status ); }
function wp_send_json_success(): void { throw new Review_Test_Response( 'json-success' ); }
function check_admin_referer( $action ): void {
    if ( ( $_POST['_wpnonce'] ?? '' ) !== wp_create_nonce( $action ) ) { throw new Review_Test_Response( 'nonce' ); }
}
function check_ajax_referer( $action, $field, $stop ): bool { return ( $_POST[ $field ] ?? '' ) === wp_create_nonce( $action ); }
function wp_create_nonce( $action ): string { return 'test-' . $action; }
function __( $text, $domain ): string { return $text; }
function esc_html__( $text, $domain ): string { return esc_html( $text ); }
function esc_attr_e( $text, $domain ): void { echo esc_html( $text ); }
function esc_html_e( $text, $domain ): void { echo esc_html( $text ); }
function esc_html( $text ): string { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ): string { return esc_html( $text ); }
function esc_url( $text ): string { return esc_html( $text ); }
function admin_url( $path ): string { return 'https://test.invalid/wp-admin/' . $path; }
function add_query_arg( $args, $url ): string { return $url . '?' . http_build_query( $args ); }
function wp_safe_redirect( $url, $status ): void { throw new Review_Test_Response( $status . ':' . $url ); }
function wp_redirect( $url, $status ): void { throw new Review_Test_Response( $status . ':' . $url ); }
function get_option( $key, $default ) { return 'easy_countdown_timers' === $key ? $GLOBALS['review_timers'] : $default; }

require __DIR__ . '/../includes/admin-suite.php';
$review_admin = true;
$review_network = $review_user_admin = false;
$review_timers = array( 'saved-timer' => array( 'deadline' => '2030-01-01' ) );
$user = $site = 1;
reset_review();
$review_action = 'tickloom_ect_review_prompt_v2';
$review_post = array( 'review_choice' => 'already', '_wpnonce' => wp_create_nonce( $review_action ) );
$embed_post = array( 'timer' => 'saved-timer', 'nonce' => wp_create_nonce( 'tickloom_ect_review_embed|saved-timer' ) );
$call = static function ( string $handler, array $post, string $method = 'POST' ): string {
    $_SERVER['REQUEST_METHOD'] = $method;
    $_POST = $post;
    try {
        Email_Countdown_Timer_Admin_Suite::$handler();
    } catch ( Review_Test_Response $result ) {
        return $result->getMessage();
    }
    throw new RuntimeException( 'No terminal response from ' . $handler );
};
$render = static function ( string $handler ): string {
    ob_start();
    Email_Countdown_Timer_Admin_Suite::$handler();
    return ob_get_clean();
};
$review_admin = false;
expect( 'die:403' === $call( 'review_response', $review_post ) && 'json-error:403' === $call( 'observe_embed', $embed_post ), 'both endpoints deny non-admin accounts' );
$review_admin = true;
foreach ( array( 'review_network', 'review_user_admin' ) as $context ) {
    $GLOBALS[ $context ] = true;
    expect( '' === $render( 'review_links' ) && 'die:403' === $call( 'review_response', $review_post ), 'non-site admin contexts cannot review' );
    $GLOBALS[ $context ] = false;
}
expect( 'die:405' === $call( 'review_response', $review_post, 'GET' ) && 'json-error:403' === $call( 'observe_embed', $embed_post, 'GET' ), 'read requests cannot change local state' );
expect( 'nonce' === $call( 'review_response', array( '_wpnonce' => 'bad' ) + $review_post ), 'nonce must match the new review action' );
expect( 'die:400' === $call( 'review_response', array( 'review_choice' => array( 'already' ) ) + $review_post ), 'array choice is rejected' );
expect( 'json-error:403' === $call( 'observe_embed', array( 'timer' => 'another-timer' ) + $embed_post ), 'nonce cannot be used with a different timer' );
expect( 'json-error:404' === $call( 'observe_embed', array( 'timer' => 'deleted', 'nonce' => wp_create_nonce( 'tickloom_ect_review_embed|deleted' ) ) ), 'a removed timer cannot be used' );
$wpdb->busy = true;
expect( 'json-error:503' === $call( 'observe_embed', $embed_post ) && '' === value( $a_key . '_v2' ), 'a failed acquisition cannot record real use' );
$destination = '303:https://wordpress.org/support/plugin/tickloom-countdown-timers/reviews/#new-post';
expect( $destination === $call( 'review_response', array( 'review_choice' => 'rate' ) + $review_post ), 'the explicit review destination still opens if the database is busy' );
$wpdb->busy = false;
expect( 'json-success' === $call( 'observe_embed', $embed_post ) && ! empty( value( $a_key . '_v2' )['used_at'] ), 'the nonce-gated copy endpoint records real use' );
expect( str_contains( $render( 'review_links' ), 'Already reviewed' ) && '' === value( $clock ), 'rendering permanent links cannot reserve a display' );
seed( $a_key . '_v2', $old_use );
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = array( 'page' => 'tickloom-timers', 'status' => 'saved' );
expect( '' === $render( 'review' ) && '' === value( $clock ), 'a save redirect does not render or reserve a card' );
$_GET = array( 'page' => 'tickloom-timers' );
expect( str_contains( $render( 'review' ), 'Remind me later' ) && 1 === value( $a_key . '_v2' )['shown'], 'the eligible site page renders and consumes one card' );
$first_clock = value( $clock );
expect( $destination === $call( 'review_response', array( 'review_choice' => 'rate' ) + $review_post ) && 'muted' === value( $a_key . '_v2' )['preference']
    && $first_clock === value( $clock ), 'writing a review mutes the plugin without affirming it' );
expect( '303:https://test.invalid/wp-admin/admin.php?page=tickloom-timers&tickloom-review-saved=1#tickloom-review-links' === $call( 'review_response', $review_post )
    && true === value( $clock )['confirmed'], 'the administrator can affirm on returning from the form' );
