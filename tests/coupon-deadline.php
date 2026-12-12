<?php
if (PHP_SAPI !== 'cli' || !defined('ABSPATH') || !function_exists('ok')) exit(1);

class WC_Coupon {
    public function __construct(private int $id) {}
    public function get_id(): int { return $this->id; }
}

$saved = $options;
$rule = ['deadline' => '2037-01-15T12:00:00', 'tz' => 'UTC', 'coupon_id' => 12, 'campaign_name' => 'Coupon fixture'];
$options['easy_countdown_timers'] = ['coupon-fixture' => $rule];
$coupon = new WC_Coupon(12);
ok($plugin->validCoupon(true, $coupon) && !$plugin->validCoupon(false, $coupon), 'coupon validity preserves the original WooCommerce decision before expiry');
$options['easy_countdown_timers']['coupon-fixture']['deadline'] = '2020-01-15T12:00:00';
ok(!$plugin->validCoupon(true, $coupon) && $plugin->validCoupon(true, new WC_Coupon(13)), 'only the linked coupon expires');
$options['easy_countdown_timers']['coupon-fixture']['deadline'] = 'invalid';
ok(!$plugin->validCoupon(true, $coupon), 'an invalid linked schedule fails closed');
ok(rejects(fn() => ECD_Config::normalize($rule + ['schedule_mode' => 'repeat', 'repeat_every_days' => 7])), 'recurring timers cannot link a coupon');

$options['easy_countdown_timers']['coupon-fixture'] = $rule;
$fixture = ['ecd_action' => 'email_countdown_timer_save',
    'original_id' => 'coupon-fixture', 'timer_id' => 'coupon-fixture', 'campaign_name' => 'Coupon fixture',
    'name_workflow' => '1', 'deadline' => $rule['deadline'], 'tz' => 'UTC'] + array_map('strval', ECD_Config::normalize($rule));
unset($fixture['coupon_id']);
$GLOBALS['test_post_types'] = [13 => 'post', 14 => 'shop_coupon'];
$GLOBALS['test_capabilities']['manage_woocommerce'] = false;
$submit_admin($fixture + ['coupon_id' => '14']);
ok(isset(Email_Countdown_Timer_Admin::state()['errors']['coupon_id']), 'an administrator without WooCommerce permission cannot attach a new coupon');
$legacy = $options['easy_countdown_timers']['coupon-fixture'];
unset($options['easy_countdown_timers']['coupon-fixture']['tz']);
ok(str_starts_with($submit_admin(array_replace($fixture, ['coupon_id' => '12', 'deadline' => '2037-01-15T12:00', 'tz' => 'Europe/Warsaw'])), 'redirect:'),
    'a legacy linked timer permits an unchanged deadline and default timezone while WooCommerce is inactive');
$options['easy_countdown_timers']['coupon-fixture'] = $legacy;
$submit_admin(array_replace($fixture, ['coupon_id' => '12', 'deadline' => '2037-01-16T12:00:00']));
ok(isset(Email_Countdown_Timer_Admin::state()['errors']['coupon_id']), 'an administrator without WooCommerce permission cannot change linked timing while WooCommerce is inactive');
ok($options['easy_countdown_timers']['coupon-fixture']['deadline'] === $rule['deadline'], 'a rejected inactive-WooCommerce timing change leaves the linked deadline unchanged');
$GLOBALS['test_capabilities']['manage_woocommerce'] = true;
ok(str_starts_with($submit_admin(array_replace($fixture, ['coupon_id' => '12', 'deadline' => '2037-01-16T12:00:00'])), 'redirect:'), 'a WooCommerce manager can change existing linked timing while WooCommerce is inactive');
ok($options['easy_countdown_timers']['coupon-fixture']['deadline'] === '2037-01-16T12:00:00', 'an authorized inactive-WooCommerce timing change saves the new deadline');
$submit_admin($fixture + ['coupon_id' => '13']);
ok(isset(Email_Countdown_Timer_Admin::state()['errors']['coupon_id']), 'an ordinary post ID is not a coupon');
$GLOBALS['test_capabilities']['manage_woocommerce'] = false;
ok(str_starts_with($submit_admin($fixture + ['coupon_id' => '0']), 'redirect:'), 'a timer administrator can unlink while WooCommerce is inactive');
ok(empty($options['easy_countdown_timers']['coupon-fixture']['coupon_id']), 'unlink removes the rule without changing the coupon');

$options = $saved;
unset($GLOBALS['test_post_types'], $GLOBALS['test_capabilities']['manage_woocommerce']);
$reset_admin();
$_GET = $_POST = [];
