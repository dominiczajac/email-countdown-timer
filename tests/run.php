<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Isolated WordPress API doubles + real GD/Imagick when available; not a full WordPress installation. */
error_reporting(E_ALL & ~E_DEPRECATED);
set_error_handler(static function ($code, $message, $file, $line) {
    if (error_reporting() & $code) throw new ErrorException($message, 0, $code, $file, $line);
    return false;
});
ob_start(); // Endpoint tests intentionally write headers.
define('ABSPATH', __DIR__.'/');
define('DAY_IN_SECONDS', 86400);
$options = $transients = $scripts = [];
$admin = true; $nonce = true; $writes = 0; $checks = 0; $statusCode = 200;
class ECD_Test_Stop extends RuntimeException {}
function add_action(...$args) {}
function do_action($name, ...$args) { foreach ($GLOBALS['test_actions'][$name] ?? [] as $handler) $handler(...$args); }
function apply_filters($name, $value, ...$args) { foreach ($GLOBALS['test_filters'][$name] ?? [] as $handler) $value=$handler($value, ...$args); return $value; }
function add_shortcode($tag, $handler) { $GLOBALS['shortcodes'][$tag] = $handler; }
function shortcode_exists($tag) { return isset($GLOBALS['shortcodes'][$tag]); }
function add_menu_page(...$args) {}
function current_user_can($cap, ...$args) {
    if (array_key_exists($cap, $GLOBALS['test_capabilities'] ?? [])) {
        $allowed = $GLOBALS['test_capabilities'][$cap];
        return is_array($allowed) ? !empty($allowed[$args[0] ?? 0]) : $allowed;
    }
    return $GLOBALS['admin'];
}
function get_post_type($id) { return $GLOBALS['test_post_types'][$id] ?? false; }
if (!function_exists('is_multisite')) {
    function is_multisite() { return false; }
}
function is_network_admin() { return $GLOBALS['test_network_admin'] ?? false; }
function is_user_admin() { return false; }
function is_admin() { return $GLOBALS['test_is_admin'] ?? false; }
if (!function_exists('wp_create_nonce')) { function wp_create_nonce($action) { return 'test-nonce-'.$action; } }
function wp_nonce_url($url, $action) { return add_query_arg('_wpnonce', 'unit-test-nonce', $url); }
function check_admin_referer($action) { if (!$GLOBALS['nonce']) throw new ECD_Test_Stop('nonce'); }
function get_current_user_id() { return $GLOBALS['test_current_user_id'] ?? 1; }
function get_user_option($key, $id) { return $GLOBALS['test_user_options'][$id][$key] ?? false; }
function update_user_option($id, $key, $value) { $GLOBALS['test_user_options'][$id][$key] = $value; return true; }
function wp_get_referer() { return false; }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_\-]/','',strtolower($value)); }
function get_option($key, $default=[]) { return $GLOBALS['options'][$key] ?? $default; }
function update_option($key, $value, $autoload=false) { $GLOBALS['options'][$key]=$value; return true; }
function get_transient($key) { return $GLOBALS['ect_transient_local'][$key] ?? $GLOBALS['transients'][$key] ?? false; }
function set_transient($key, $value, $ttl) {
    $GLOBALS['writes']++;
    if (isset($GLOBALS['test_set_transient'])) return ($GLOBALS['test_set_transient'])($key, $value, $ttl);
    $GLOBALS['transients'][$key]=$value;
    return true;
}
function delete_transient($key) { unset($GLOBALS['transients'][$key]); }
function sanitize_title($text) { return trim(preg_replace('/[^a-z0-9_%\-]+/', '-', strtolower(strip_tags($text))), '-'); }
function sanitize_text_field($text) { return trim(strip_tags($text)); }
function sanitize_hex_color($text) { return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD', $text) ? $text : null; }
function wp_unslash($text) { return is_array($text) ? array_map('wp_unslash', $text) : (is_string($text) ? stripslashes($text) : $text); }
function __($text, $domain) { return $GLOBALS['test_translations'][$text] ?? $text; }
function esc_html__($text, $domain) { return esc_html(__($text, $domain)); }
function esc_html_e($text, $domain) { echo esc_html__($text, $domain); }
function esc_attr_e($text, $domain) { echo esc_attr__($text, $domain); }
function esc_attr__($text, $domain) { return esc_attr(__($text, $domain)); }
function esc_html($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return esc_html($text); }
function esc_textarea($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); }
function wp_enqueue_style($handle, ...$args) { $GLOBALS['styles'][$handle]=$args; }
function esc_url($text) { return esc_attr($text); }
function wp_date($format) { return date($format); }
function wp_timezone_string() { return $GLOBALS['ect_site_tz'] ?? 'Europe/Warsaw'; }
if ( ! function_exists( 'wp_json_encode' ) ) {
    function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ); }
}
function admin_url($path) { return 'https://example.test/wp-admin/'.$path; }
function home_url($path) { return 'https://example.test'.$path; }
function plugins_url($path, $file) { return 'https://example.test/wp-content/plugins/email-countdown-timer/'.$path; }
function add_query_arg($args, $arg2=null, $arg3=null) {
    if (!is_array($args)) { $args=[$args=>$arg2]; $url=$arg3; } else $url=$arg2;
    $parts=parse_url($url); parse_str($parts['query']??'', $query);
    foreach ($args as $key=>$value) { if ($value === false) unset($query[$key]); else $query[$key]=$value; }
    return explode('?', $url)[0].'?'.http_build_query($query);
}
function shortcode_atts($defaults, $atts) { return array_merge($defaults, array_intersect_key($atts, $defaults)); }
function wp_unique_id($prefix) { static $id=0; return $prefix.(++$id); }
function wp_generate_uuid4() {
    if (!empty($GLOBALS['test_uuid_sequence'])) return array_shift($GLOBALS['test_uuid_sequence']);
    static $sequence=0;
    $hex=hash('sha256','uuid-fixture-'.++$sequence);
    return substr($hex,0,8).'-'.substr($hex,8,4).'-4'.substr($hex,13,3).'-8'.substr($hex,17,3).'-'.substr($hex,20,12);
}
function wp_enqueue_script($handle, ...$args) { $GLOBALS['scripts'][$handle]=$args; }
function wp_nonce_field($action) { echo '<input type="hidden" name="_wpnonce" value="test">'; }
function selected($a, $b) { if ($a===$b) echo 'selected'; }
function checked($value) { if ($value) echo 'checked'; }
function submit_button($text) { echo '<button>'.esc_html($text).'</button>'; }
function wp_die($message, ...$args) { throw new ECD_Test_Stop('die:'.$message); }
function wp_safe_redirect($url) { throw new ECD_Test_Stop('redirect:'.$url); }
function status_header($code) { $GLOBALS['statusCode']=$code; }
function ok($value, $message) { $GLOBALS['checks']++; if (!$value) throw new RuntimeException('FAIL: '.$message); }
function rejects(callable $fn) { try { $fn(); } catch (InvalidArgumentException|RuntimeException $e) { return true; } return false; }
require __DIR__.'/render-lock-double.php';
require __DIR__.'/../email-countdown-timer.php';
// CLI-only adapters keep the historical regression tests and frozen oracle unchanged.
class_alias('Email_Countdown_Timer_Config', 'ECD_Config');
class_alias('Email_Countdown_Timer_Renderer', 'ECD_Renderer');
class_alias('Email_Countdown_Timer_Plugin', 'ECD_Plugin_Colons_Fix');
define('ECD_PLUGIN_DIR', EMAIL_COUNTDOWN_TIMER_DIR);
$plugin=new ECD_Plugin_Colons_Fix();
require __DIR__.'/accept-header.php';
// Explicitly preserve the saved v12.1 labels in the legacy rendering fixture.
$base=ECD_Config::normalize(['deadline'=>'2027-12-31T23:59:59', 'label_d'=>'Dni', 'label_h'=>'Godz', 'label_m'=>'Min', 'label_s'=>'Sek']);
ok($base['label_d']==='Dni' && $base['label_h']==='Godz' && $base['tz']==='Europe/Warsaw', 'saved legacy labels and time zone preserved');
ok(ECD_Config::deadline($base)===(new DateTimeImmutable($base['deadline'], new DateTimeZone('Europe/Warsaw')))->getTimestamp(), 'timezone preserved');
$warsaw = new DateTimeZone('Europe/Warsaw');
$repeat = ECD_Config::normalize(['schedule_mode'=>'repeat','repeat_every_days'=>1,'deadline'=>'2027-03-27T18:00', 'tz'=>'Europe/Warsaw']);
$repeatBoundary = (new DateTimeImmutable('2027-03-27 18:00', $warsaw))->getTimestamp();
ok(ECD_Config::deadline($repeat, $repeatBoundary - 1) === $repeatBoundary, 'repeat holds until the exact boundary');
ok(ECD_Config::deadline($repeat, $repeatBoundary) === $repeatBoundary + 23 * 3600, 'repeat preserves local time across the spring clock change');
$dates = ECD_Config::normalize(['schedule_mode'=>'dates','deadline_list'=>'2027-02-02 18:00, 2027-01-15 18:00, 2027-02-02T18:00:00','tz'=>'UTC']);
ok(substr_count($dates['deadline_list'], ',') === 1, 'equivalent wall-clock timestamps are deduplicated');
$first = (new DateTimeImmutable('2027-01-15T18:00:00Z'))->getTimestamp();
$last = (new DateTimeImmutable('2027-02-02T18:00:00Z'))->getTimestamp();
ok(ECD_Config::deadline($dates, $first - 1) === $first && ECD_Config::deadline($dates, $first) === $last, 'the next deadline is selected from an unordered date list');
ok(ECD_Config::deadline($dates, $last + 1) === $last, 'a date list ends at its final deadline');
ok(rejects(fn()=>ECD_Config::normalize(['schedule_mode'=>'dates','deadline_list'=>'2027-02-30 18:00'])) &&
    rejects(fn()=>ECD_Config::normalize(['schedule_mode'=>'repeat','repeat_every_days'=>0])), 'invalid schedules are rejected');
$forever = ECD_Config::normalize(['schedule_mode'=>'evergreen','duration_minutes'=>12]);
ok(ECD_Config::deadline($forever, $first) === $first + 720, 'evergreen resolves a relative preview duration');
$fromSend = ECD_Config::normalize(['schedule_mode'=>'sent','deadline'=>'2027-01-15 18:00','duration_minutes'=>45,'tz'=>'UTC']);
ok(ECD_Config::deadline($fromSend, $last) === $first + 2700, 'send mode is calculated from the planned send time independently of opening');
foreach (['2027-02-30T12:00', '+1 hour', '', '2027-12-31T99:00'] as $date) ok(rejects(fn()=>ECD_Config::normalize(['deadline'=>$date])), 'invalid date');
foreach (['font'=>'../outside.ttf', 'fixed_width'=>1000000, 'size_digit'=>[], 'lc'=>'red', 'label_s'=>str_repeat('x',257), 'tz'=>'not/a-zone'] as $key=>$value) {
    ok(rejects(fn()=>ECD_Config::normalize(array_replace($base, [$key=>$value]))), 'reject '.$key);
}
ok(ECD_Config::text(['id'=>['payload']], 'id')==='', 'array query rejected');
ok(ECD_Config::fontPath('../outside.ttf')===null, 'font traversal');
ok(rejects(fn()=>ECD_Config::checkCanvas(4000,4000)), 'canvas budget');
$options['easy_countdown_timers']=['sale'=>$base];
$_POST=['ecd_action'=>'save_timer', 'timer_id'=>'sale'];
$before=$options; $admin=false; $plugin->handleFormSave(); ok($options===$before, 'unauthorized write denied');
$admin=true; $nonce=false;
try { $plugin->handleFormSave(); } catch (ECD_Test_Stop $e) { ok($e->getMessage()==='nonce', 'nonce required'); }
ok($options===$before, 'invalid nonce unchanged'); $nonce=true;
$_SERVER['REQUEST_METHOD']='POST';
$_POST=array_merge(array_map('strval',$base), ['ecd_action'=>'email_countdown_timer_save', 'timer_id'=>'sale', 'original_id'=>'sale', 'label_d'=>"D\\'ni"]);
try { $plugin->handleFormSave(); } catch (ECD_Test_Stop $e) { ok(str_starts_with($e->getMessage(),'redirect:'), 'save redirects'); }
ok($options['easy_countdown_timers']['sale']['label_d']==="D'ni", 'unslash once');
$_GET=['edit'=>'sale']; ob_start(); $plugin->renderAdminPage(); $html=ob_get_clean();
preg_match('/<input\b[^>]*\bid="ect-timer_id"[^>]*>/', $html, $id_control);
ok(!empty($id_control[0]) && str_contains($id_control[0], 'readonly') && !preg_match('/\sdisabled(?:\s|=|>)/', $id_control[0]), 'editable form submits its enabled readonly ID control');
ok(strpos($html, '2027-12-31T23:59:59')!==false, 'deadline seconds preserved');
$_GET=['edit'=>['x']]; ob_start(); $plugin->renderAdminPage(); ob_end_clean(); ok(true,'array edit input');
require __DIR__.'/admin-review.php';
// Start a separate public request with a fresh enqueue registry.
$scripts = [];
$short=$plugin->renderShortcode(['id'=>'sale']); $short2=$plugin->renderShortcode(['id'=>'sale']);
ok(strpos($short,'data-ecd-src=')!==false && strpos($short,'mode=anim')!==false && strpos($short,'<script')===false, 'safe shortcode');
ok($short!==$short2 && count($scripts)===1, 'unique IDs, single script handle');
ok(!str_contains($short, 'data-ecd-layer-id=') && !isset($scripts['email-countdown-timer-datalayer']), 'analytics remains off by default');
$options[Email_Countdown_Timer_Data_Settings::DATALAYER_OPTION] = '1';
$scripts = [];
$layer_short = $plugin->renderShortcode(['id'=>'sale']);
ok(str_contains($layer_short, 'data-ecd-layer-id="sale"') && isset($scripts['email-countdown-timer-datalayer']), 'public shortcode opts in to analytics');
$GLOBALS['test_is_admin'] = true;
$scripts = [];
$admin_short = $plugin->renderShortcode(['id'=>'sale']);
ok(!str_contains($admin_short, 'data-ecd-layer-id=') && !isset($scripts['email-countdown-timer-datalayer']), 'admin previews do not report analytics');
$GLOBALS['test_is_admin'] = false;
unset($options[Email_Countdown_Timer_Data_Settings::DATALAYER_OPTION]);
$options['easy_countdown_timers']['cycle']=$repeat;
ok(str_contains($plugin->renderShortcode(['id'=>'cycle']),'mode=anim'), 'recurring shortcode keeps the styled image path');
unset($options['easy_countdown_timers']['cycle']);
ok($plugin->renderShortcode(['id'=>['x']])==='', 'array shortcode input');
$_POST=['ecd_action'=>'email_countdown_timer_delete','timer_id'=>'sale','confirm_delete'=>'1'];
try { $plugin->handleFormSave(); } catch (ECD_Test_Stop $e) {}
ok(!isset($options['easy_countdown_timers']['sale']), 'delete');
$method=new ReflectionMethod($plugin, 'generateImage'); $method->setAccessible(true);
$_GET=['ecd'=>'unknown']; ob_start(); $method->invoke($plugin); $pixel=ob_get_clean();
ok($statusCode===404 && str_starts_with($pixel,"\x89PNG") && $writes===0, 'unknown timer cheap 404');
$options['easy_countdown_timers']=['sale'=>$base];
$skip='';
if (getenv('ECD_REQUIRE_IMAGICK') !== false) ok(class_exists('Imagick') === (getenv('ECD_REQUIRE_IMAGICK') === '1'), 'expected Imagick capability');
if (function_exists('imagecreatetruecolor')) {
    require __DIR__.'/legacy-frame.php';
    $renderer=new ECD_Renderer(); $legacy=new ECD_Legacy_Frame();
    $labels=['d'=>'Dni','h'=>'Godz','m'=>'Min','s'=>'Sek'];
    foreach ([0,1,59,60,3599,3600,86399,86400,86401,8640000] as $remaining) {
        foreach ([false,true] as $hide) foreach ([0,600] as $width) {
            $args=[$remaining,'#FFFFFF','#000000','#666666','',40,12,$hide,$labels,$width];
            $a=$renderer->drawFrame(...$args); $b=$legacy->drawFrame(...$args);
            ob_start(); imagepng($a); $new=ob_get_clean(); ob_start(); imagepng($b); $old=ob_get_clean();
            ok($new===$old, 'pixel-identical legacy layout '.$remaining); unset($a,$b);
        }
    }
    $fontCandidates = ['/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', '/usr/share/fonts/truetype/liberation2/LiberationSans-Regular.ttf'];
    foreach ($fontCandidates as $systemFont) {
        if (!is_file($systemFont)) continue;
        $fontDir=ECD_PLUGIN_DIR.'fonts';
        if (!is_dir($fontDir)) mkdir($fontDir);
        $fontName='ecd-test-'.bin2hex(random_bytes(6)).'.ttf';
        copy($systemFont, $fontDir.'/'.$fontName);
        try {
            $renderer=new ECD_Renderer();
            for ($i=0; $i<60; $i++) {
                $args=[86410-$i,'#FFF','#000','#666',$fontName,40,12,true,$labels,600];
                $a=$renderer->drawFrame(...$args); $b=$legacy->drawFrame(...$args);
                ob_start(); imagepng($a); $new=ob_get_clean(); ob_start(); imagepng($b); $old=ob_get_clean();
                ok($new===$old, 'TTF pixel equality across day boundary'); unset($a,$b);
            }
            $boxes=new ReflectionProperty($renderer,'boxes'); $boxes->setAccessible(true);
            ok(count($boxes->getValue($renderer))<100,'font metric memoization (<100 vs >600 calls)');
            $outside=tempnam(sys_get_temp_dir(),'ecd-font-');
            $link=$fontDir.'/ecd-outside.ttf';
            if (function_exists('symlink') && !file_exists($link)) {
                symlink($outside,$link);
                try { ok(ECD_Config::fontPath('ecd-outside.ttf')===null,'symlink escape denied'); }
                finally { unlink($link); }
            }
            unlink($outside);
        } finally { unlink($fontDir.'/'.$fontName); }
        break;
    }
    $now=time(); $png=$renderer->render($base,$now+3600,$now,'png'); ok(getimagesizefromstring($png)['mime']==='image/png','PNG');
    $gif=$renderer->render($base,$now+86410,$now,'gif'); ok(getimagesizefromstring($gif)['mime']==='image/gif','GIF');
    if (class_exists('Imagick')) {
        $animation=new Imagick(); $animation->readImageBlob($gif);
        ok($animation->getNumberImages()===60, '60 GIF frames');
        $coalesced=$animation->coalesceImages();
        foreach ($coalesced as $index=>$frame) {
            ok($frame->getImageDelay()===100,'one-second frame');
            $expected=$renderer->drawFrame(max(0,86410-$index),'#FFFFFF','#000000','#666666','',40,12,false,$labels);
            ob_start(); imagegif($expected); $expectedBlob=ob_get_clean(); unset($expected);
            $reference=new Imagick(); $reference->readImageBlob($expectedBlob);
            ok($frame->compareImages($reference, Imagick::METRIC_ABSOLUTEERRORMETRIC)[1]===0.0,'GIF frame pixels');
            $reference->clear();
        }
        $coalesced->clear(); $animation->clear();
    }
    $_GET=['ecd'=>'sale','mode'=>'email']; $writes=0; $fixedNow=1790580000;
    ob_start(); $method->invoke($plugin,false,$fixedNow); $first=ob_get_clean();
    $_GET['_t']='unique-client-cache-buster'; ob_start(); $method->invoke($plugin,false,$fixedNow); $second=ob_get_clean();
    ok($first===$second && $writes===1, 'shared cache ignores cache-buster');
    $options['easy_countdown_timers']['sale']['lc']='#FF0000'; ob_start(); $method->invoke($plugin,false,$fixedNow); $third=ob_get_clean();
    ok($third!==$second && $writes===2 && count($transients)===1, 'label color invalidates same cache slot');
    ob_start(); $method->invoke($plugin,false,$fixedNow+15); ob_end_clean();
    ok($writes===3 && count($transients)===1, 'next bucket reuses storage slot');
    $before=$writes; ob_start(); $method->invoke($plugin,true); $head=ob_get_clean(); ok($head==='' && $writes===$before,'HEAD no rendering');
} else {
    $skip='; SKIP native image tests (GD not installed)';
    if (getenv('ECD_REQUIRE_GD')==='1') throw new RuntimeException('GD required in CI');
}
$dispatch = ['schedule_mode'=>'shipping', 'tz'=>'Europe/Warsaw', 'shipping_cutoff'=>'14:00',
    'shipping_days'=>'1,2,3,4,5', 'shipping_holidays'=>'2026-12-25',
    'shipping_exceptions'=>'2026-12-26=11:00', 'shipping_closed_text'=>'Next dispatch window'];
$shipping=Email_Countdown_Timer_Config::normalize($dispatch);
$state=static fn(string $at): array => Email_Countdown_Timer_Config::shipping_state($shipping,strtotime($at));
ok($state('2026-12-24T12:59:59Z')===['active'=>true,'until'=>strtotime('2026-12-24T13:00:00Z')], 'shipping closes at 14:00 in the timer zone, not the browser zone');
ok(!$state('2026-12-24T13:00:00Z')['active'], 'shipping cutoff is an exclusive boundary');
ok(!$state('2026-12-25T10:00:00Z')['active'], 'a holiday overrides the working weekdays');
ok($state('2026-12-26T09:00:00Z')===['active'=>true,'until'=>strtotime('2026-12-26T10:00:00Z')], 'a special cutoff can reopen a Saturday');
ok(!$state('2026-12-27T09:00:00Z')['active'], 'an ordinary weekend is closed');
ok($state('2026-06-02T10:00:00Z')['until']===strtotime('2026-06-02T12:00:00Z'), 'shipping follows summer daylight saving offsets');
try { Email_Countdown_Timer_Config::normalize(['shipping_holidays'=>'2027-02-29'] + $dispatch); ok(false,'invalid holiday rejected'); }
catch (InvalidArgumentException $expected) { ok(true,'invalid holiday rejected'); }
try { Email_Countdown_Timer_Config::normalize(['coupon_id'=>'5'] + $dispatch); ok(false,'shipping cannot alter coupons'); }
catch (InvalidArgumentException $expected) { ok(true,'shipping cannot alter coupons'); }
require __DIR__.'/english-ui.php';
require __DIR__.'/internationalization.php';
require __DIR__.'/admin-ui.php';
require __DIR__.'/timezone-ui.php';
require __DIR__.'/campaign-management.php';
require __DIR__.'/label-presets.php';
require __DIR__.'/custom-presets.php';
require __DIR__.'/timer-names.php';
require __DIR__.'/coupon-deadline.php';
require __DIR__.'/alt-privacy-lock.php';
// Other browser and renderer suites load this file with their own WordPress doubles.
if ( __FILE__ === realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) ) {
    require __DIR__.'/campaign-drafts.php';
}
$summary='PASS '.$checks.' assertions on PHP '.PHP_VERSION.$skip."\n";
ob_end_clean(); echo $summary;
