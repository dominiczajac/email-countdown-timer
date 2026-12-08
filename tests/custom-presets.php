<?php
/** Named presets store only editor presentation settings and are copied, not linked. */
if ( PHP_SAPI !== 'cli' || ! defined( 'ABSPATH' ) || ! function_exists( 'ok' ) ) { exit( 1 ); }
$preset_options_before = $options;
$presets_key = Email_Countdown_Timer_Presets::OPTION;
$appearance = array(
    'bg' => 'fef', 'dc' => '#123456', 'lc' => '#335577', 'font' => Email_Countdown_Timer_Fonts::BUNDLED_CHOICE,
    'size_digit' => '27', 'size_label' => '10', 'fixed_width' => '330', 'hide_days' => '1',
    'label_d' => 'Calendar days', 'label_h' => 'Hours remain', 'label_m' => 'Minutes remain', 'label_s' => '',
);
$outside = array( 'campaign_name' => 'Private metadata', 'timer_id' => 'source-timer', 'deadline' => '2030-01-02T03:04:00', 'tz' => 'America/New_York', 'schedule_mode' => 'recurring', 'coupon_id' => '5', 'alt' => 'Hidden', 'expiry_image_id' => '18' );
$original = Email_Countdown_Timer_Config::normalize( array( 'deadline' => $outside['deadline'], 'tz' => $outside['tz'] ) );
$options['easy_countdown_timers'] = array( 'source-timer' => $original );
$presets_before_timer = $options['easy_countdown_timers'];
$result = Email_Countdown_Timer_Presets::save( 'My sale design', $appearance + $outside );
$preset_id = $result['data']['id'] ?? '';
ok( 200 === $result['status'] && isset( $options[ $presets_key ][ $preset_id ] ) && $wpdb->owner === null, 'custom preset is saved and its database lock is released' );
$presets = Email_Countdown_Timer_Presets::all();
$settings = $presets[ $preset_id ]['settings'];
ok( count( $settings ) === count( $appearance ) && ! array_diff_key( $appearance, $settings ) && ! array_intersect_key( $settings, $outside ), 'no timing, name, timer ID, coupon, media or alt text stored in a preset' );
$expected_appearance = array_replace( $appearance, array( 'bg' => '#fef', 'size_digit' => 27, 'size_label' => 10, 'fixed_width' => 330, 'hide_days' => 1 ) );
ok( $settings === array_replace( $settings, $expected_appearance ), 'custom appearance uses normal bounded values and retains blank labels and bundled font' );
ok( $options['easy_countdown_timers'] === $presets_before_timer, 'saving a preset does not save any timer' );
// WordPress uses different default umlaut normalization in German and English.
if ( ! function_exists( 'remove_accents' ) ) {
    function remove_accents( $value, $locale = '' ) {
        $locale = $locale ?: ( $GLOBALS['ecd_test_preset_locale'] ?? 'en_US' );
        return strtr( $value, 'de_DE' === $locale ? array( 'ä' => 'ae', 'Ä' => 'Ae' ) : array( 'ä' => 'a', 'Ä' => 'A' ) );
    }
}
$GLOBALS['ecd_test_preset_locale'] = 'de_DE';
$locale_created = Email_Countdown_Timer_Presets::save( 'Käse-Sommer', $appearance );
$locale_id = $locale_created['data']['id'] ?? '';
$GLOBALS['ecd_test_preset_locale'] = 'en_US';
$preset_after_locale = Email_Countdown_Timer_Presets::all()[ $locale_id ] ?? null;
ok( 200 === $locale_created['status'] && 'Käse-Sommer' === ( $preset_after_locale['label'] ?? '' ), 'an accented preset stays visible when the WordPress locale changes' );
ok( 409 === Email_Countdown_Timer_Presets::save( 'KÄSE-SOMMER', $appearance )['status'] && 200 === Email_Countdown_Timer_Presets::remove( $locale_id )['status'], 'accented names keep duplicate protection and remain removable after locale changes' );
unset( $GLOBALS['ecd_test_preset_locale'] );
$option_before_bad_preset = $options;
ok( 409 === Email_Countdown_Timer_Presets::save( ' MY sale design ', array_replace( $appearance, array( 'bg' => '#123' ) ) )['status'] && $options === $option_before_bad_preset, 'duplicate preset name cannot replace the original' );
foreach ( array( array( 'bg' => 'red' ), array( 'font' => '/tmp/made-up-font.ttf' ), array( 'hide_days' => '2' ), array( 'label_s' => array() ), array( 'size_digit' => '201' ) ) as $bad_change ) {
    ok( 400 === Email_Countdown_Timer_Presets::save( 'Other name', array_replace( $appearance, $bad_change ) )['status'] && $options === $option_before_bad_preset, 'malformed preset appearance leaves storage unchanged' );
}
ok( 400 === Email_Countdown_Timer_Presets::save( str_repeat( 'z', 81 ), $appearance )['status'] && $options === $option_before_bad_preset, 'oversize preset name cannot be stored' );
if ( function_exists( 'imagecreatetruecolor' ) ) {
    ok( 400 === Email_Countdown_Timer_Presets::save( 'Unreadable bitmap labels', array_replace( $appearance, array( 'font' => '', 'label_h' => 'Godzinę' ) ) )['status'] && $options === $option_before_bad_preset, 'a preset cannot store non-ASCII labels with bitmap fallback' );
}
$wpdb->allow = false;
ok( 503 === Email_Countdown_Timer_Presets::save( 'Another name', $appearance )['status'] && $options === $option_before_bad_preset, 'write contention cannot partially update a preset' );
$wpdb->allow = true;
$admin = $nonce = true;
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = $_GET = array();
$reset_admin();
ob_start(); Email_Countdown_Timer_Admin::quick_create_form( 'ect-dashboard' ); $quick_form = ob_get_clean();
ok( str_contains( $quick_form, 'value="' . $preset_id . '"' ) && str_contains( $quick_form, 'My sale design' ) && str_contains( $quick_form, 'value="classic"' ), 'native menu offers both saved and built-in presets' );
$quick_custom = array( 'ecd_action' => 'email_countdown_timer_save', 'creation_mode' => 'quick', 'timer_id' => 'new-from-preset', 'campaign_name' => 'New campaign', 'appearance_preset' => $preset_id, 'label_preset' => 'pl', 'deadline' => '2031-02-04T11:22:00', 'tz' => 'America/Los_Angeles', 'bg' => '#000000', 'hide_days' => '0', 'label_s' => 'Overposted seconds' );
ok( str_starts_with( $submit_admin( $quick_custom ), 'redirect:' ), 'custom preset works in a native quick-create POST' );
$created_from_preset = $options['easy_countdown_timers']['new-from-preset'];
ok( array_intersect_key( $created_from_preset, $settings ) === $settings, 'quick create copies exact appearance, hide-days and blank labels without overposted fields or language override' );
ok( $quick_custom['deadline'] === $created_from_preset['deadline'] && $quick_custom['tz'] === $created_from_preset['tz'] && $quick_custom['campaign_name'] === $created_from_preset['campaign_name'] && $original === $options['easy_countdown_timers']['source-timer'] && ! isset( $created_from_preset['appearance_preset'] ), 'quick create uses its new schedule and name without linking state' );
$before_stale_font = $options;
$options[ $presets_key ][ $preset_id ]['settings']['font'] = 'Removed-Test-Font.ttf';
$stale_font_quick = array_replace( $quick_custom, array( 'timer_id' => 'from-missing-preset-font', 'campaign_name' => 'New using fallback' ) );
ok( str_starts_with( $submit_admin( $stale_font_quick ), 'redirect:' ) && '' === $options['easy_countdown_timers']['from-missing-preset-font']['font'] && '' === $options['easy_countdown_timers']['from-missing-preset-font']['label_s'], 'a missing preset font uses the bitmap fallback without changing a custom blank label' );
$options = $before_stale_font;
ok( 200 === Email_Countdown_Timer_Presets::remove( $preset_id )['status'] && $created_from_preset === $options['easy_countdown_timers']['new-from-preset'], 'deleting a preset leaves previously created timers intact' );
$after_preset_removal = $options;
$submit_admin( array_replace( $quick_custom, array( 'timer_id' => 'from-stale-preset' ) ) );
ok( isset( Email_Countdown_Timer_Admin::state()['errors']['form'] ) && $options === $after_preset_removal && 404 === Email_Countdown_Timer_Presets::remove( $preset_id )['status'], 'a deleted selection no longer writes or removes data' );

$bad_settings_name = 'Broken design';
$bad_settings_id = 'custom-' . substr( hash( 'sha256', strtolower( $bad_settings_name ) ), 0, 24 );
$options[ $presets_key ] = array(
    $preset_id => array( 'label' => 'Wrong name for ID', 'settings' => $settings ),
    $bad_settings_id => array( 'label' => $bad_settings_name, 'settings' => array_replace( $settings, array( 'hide_days' => '3' ) ) ),
);
ok( array() === Email_Countdown_Timer_Presets::all(), 'mismatched preset IDs and malformed settings are not offered in the editor' );
$options[ $presets_key ] = array();
for ( $preset_number = 1; $preset_number <= 31; ++$preset_number ) {
    $fixture_name = 'Design ' . $preset_number;
    $fixture_id = 'custom-' . substr( hash( 'sha256', strtolower( $fixture_name ) ), 0, 24 );
    $options[ $presets_key ][ $fixture_id ] = array( 'label' => $fixture_name, 'settings' => $settings );
}
ok( 30 === count( Email_Countdown_Timer_Presets::all() ) && 409 === Email_Countdown_Timer_Presets::save( 'One more design', $appearance )['status'] && 31 === count( $options[ $presets_key ] ), 'a manually overfilled option reads at most 30 records and rejects additional writes' );
$options = $after_preset_removal;

// The standalone main suite has no Gutenberg doubles for these three functions.
if ( ! function_exists( 'check_ajax_referer' ) ) {
    class ECD_Test_Preset_Response extends RuntimeException {
        public function __construct( public int $http_status, public array $payload ) { parent::__construct( 'preset-ajax' ); }
    }
    function check_ajax_referer( $action, $field, $die ) { return $GLOBALS['nonce'] && ( $_POST[ $field ] ?? null ) === wp_create_nonce( $action ); }
    function wp_send_json_error( $data, $status ) { throw new ECD_Test_Preset_Response( $status, $data ); }
    function wp_send_json_success( $data ) { throw new ECD_Test_Preset_Response( 200, $data ); }
    $ajax = static function () {
        try { Email_Countdown_Timer_Presets::handle_ajax(); }
        catch ( ECD_Test_Preset_Response $response ) { return $response; }
        throw new RuntimeException( 'Preset AJAX handler did not return JSON' );
    };
    $_POST = $appearance + $outside + array( 'operation' => 'save', 'preset_name' => 'Via AJAX', 'nonce' => wp_create_nonce( Email_Countdown_Timer_Presets::ACTION ) );
    $admin = false;
    ok( 403 === $ajax()->http_status && $options === $after_preset_removal, 'preset AJAX rejects a user without manage_options' );
    $admin = true; $_SERVER['REQUEST_METHOD'] = 'GET';
    ok( 405 === $ajax()->http_status && $options === $after_preset_removal, 'preset AJAX requires POST' );
    $_SERVER['REQUEST_METHOD'] = 'POST'; $nonce = false;
    ok( 403 === $ajax()->http_status && $options === $after_preset_removal, 'preset AJAX rejects a missing or invalid nonce' );
    $nonce = true;
    $_POST['preset_name'] = str_repeat( 'ä', 41 );
    $long_result = $ajax();
    ok( 400 === $long_result->http_status && str_contains( $long_result->payload['message'], 'exceeds 80 bytes' ) && $options === $after_preset_removal, 'a long multibyte name receives a useful byte-limit error, without a write' );
    $_POST['preset_name'] = 'Via AJAX';
    $ajax_result = $ajax();
    ok( 200 === $ajax_result->http_status && $ajax_result->payload['preset']['settings'] === $settings && $options['easy_countdown_timers'] === $after_preset_removal['easy_countdown_timers'], 'valid preset AJAX stores only appearance without writing a timer' );
}
$options = $preset_options_before;
$reset_admin(); $_GET = $_POST = array();
