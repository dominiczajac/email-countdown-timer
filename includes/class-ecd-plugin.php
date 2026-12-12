<?php
/** Timer administration and public image output. */
if (!defined('ABSPATH')) exit;
class Email_Countdown_Timer_Plugin {
    public const MENU_PAGE = 'tickloom-timers';
    public const SHORTCODE = 'tickloom_timer';
    private const OPTION_KEY = 'easy_countdown_timers';
    private const VERSION = EMAIL_COUNTDOWN_TIMER_VERSION;
    private const PIXEL = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
    public function __construct() {
        if (Email_Countdown_Timer_Config::public_action() !== '') {
            // Dynamic images only; the bootstrap also sets DONOTCACHEPAGE.
            add_filter('flying_press_is_cacheable', '__return_false');
        }
        add_action('admin_menu', [$this, 'redirectLegacyAdmin'], 0);
        add_action('admin_menu', [$this, 'registerAdminMenu']);
        add_action('wp_dashboard_setup', [$this, 'registerDashboardWidget']);
        add_action('admin_init', [$this, 'handleFormSave']);
        add_action('admin_post_email_countdown_timer_design_preview', [$this, 'designPreview']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);
        add_action('init', [$this, 'listenForImageRequest']);
        add_shortcode(self::SHORTCODE, [$this, 'renderShortcode']);
        add_action('plugins_loaded', function (): void {
            if (class_exists('WooCommerce')) add_filter('woocommerce_coupon_is_valid', [$this, 'validCoupon'], 20, 2);
        });
        // Retain saved embeds during upgrades and defer to an existing handler.
        if (!shortcode_exists('ecd_timer')) add_shortcode('ecd_timer', [$this, 'renderShortcode']);
    }
    public function registerAdminMenu(): void {
        require_once __DIR__.'/class-email-countdown-timer-admin.php';
        $page_title = __('Tickloom Countdown Timers', 'tickloom-countdown-timers');
        $hook = add_menu_page($page_title, __('Tickloom timers', 'tickloom-countdown-timers'), 'manage_options', self::MENU_PAGE, [$this, 'renderAdminPage'], 'dashicons-clock', 100);
        add_submenu_page(self::MENU_PAGE, $page_title, __('Timers', 'tickloom-countdown-timers'), 'manage_options', self::MENU_PAGE);
        Email_Countdown_Timer_Admin::add_screen($hook);
    }
    public function enqueueAdminAssets(string $hook): void {
        if (class_exists('Email_Countdown_Timer_Admin', false)) Email_Countdown_Timer_Admin::enqueue($hook);
    }
    public function registerDashboardWidget(): void {
        if (!current_user_can('manage_options')) return;
        require_once __DIR__.'/class-email-countdown-timer-admin.php';
        Email_Countdown_Timer_Admin::register_dashboard_widget();
    }
    private function getTimers(): array {
        $timers = get_option(self::OPTION_KEY, []);
        return is_array($timers) ? array_filter($timers, 'is_array') : [];
    }
    /** Enforce the linked deadline on WooCommerce's server-side validation path. */
    public function validCoupon(bool $valid, \WC_Coupon $coupon): bool {
        if (!$valid) return false;
        $id = $coupon->get_id();
        $now = time();
        foreach ($this->getTimers() as $timer) {
            if (!$id || (int) Email_Countdown_Timer_Config::text($timer, 'coupon_id') !== $id) continue;
            try {
                if ($now >= Email_Countdown_Timer_Config::deadline($timer, $now)) return false;
            } catch (InvalidArgumentException $error) {
                return false;
            }
        }
        return true;
    }
    public function handleFormSave(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The design endpoint handles its own checks and never dispatches a save.
        if (isset($_POST['action']) && 'email_countdown_timer_design_preview' === $_POST['action']) return;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Selects a handler; capability, POST and nonce are checked before saving.
        $action = isset($_POST['ecd_action']) && is_string($_POST['ecd_action']) ? sanitize_text_field(wp_unslash($_POST['ecd_action'])) : '';
        if (in_array($action, ['email_countdown_timer_save', 'email_countdown_timer_delete', 'email_countdown_timer_archive', 'email_countdown_timer_restore'], true)) {
            require_once __DIR__.'/class-email-countdown-timer-admin.php';
            Email_Countdown_Timer_Admin::handle_post();
            return;
        }
        if ($action !== 'save_timer' || !current_user_can('manage_options')) return;
        check_admin_referer('ecd_save_timer_nonce');
        // Old forms cannot bypass the current editor's validation and delete confirmation.
        // Keep the old nonce/capability gate, but perform no legacy mutation or redirect.
        wp_die(esc_html__('This form version is no longer supported. Reload Tickloom Countdown Timers and use the current editor. No timer data was changed.', 'tickloom-countdown-timers'), '', ['response'=>409]);
        return;
    }
    public function redirectLegacyAdmin(): void {
        if (($GLOBALS['pagenow'] ?? '') !== 'admin.php' || Email_Countdown_Timer_Config::request_method('GET') !== 'GET' || !current_user_can('manage_options')) return;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation on the same site's admin screen.
        $page = isset($_GET['page']) && is_string($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
        if ($page !== 'ecd-timers') return;
        require_once __DIR__.'/class-email-countdown-timer-admin.php';
        wp_safe_redirect(Email_Countdown_Timer_Admin::url(Email_Countdown_Timer_Admin::query()));
        exit;
    }
    public function renderAdminPage(): void {
        require_once __DIR__.'/class-email-countdown-timer-admin.php';
        Email_Countdown_Timer_Admin::render();
    }
    public function designPreview(): void {
        require_once __DIR__.'/class-email-countdown-timer-admin.php';
        Email_Countdown_Timer_Admin::design_preview();
    }
    public function renderShortcode($atts): string {
        $a = shortcode_atts(['id'=>''], is_array($atts) ? $atts : []);
        $id = Email_Countdown_Timer_Config::id(Email_Countdown_Timer_Config::text($a, 'id'));
        if ($id === '') return '';
        $timers = $this->getTimers();
        $saved = $timers[$id] ?? [];
        require_once __DIR__.'/class-email-countdown-timer-website.php';
        if (!Email_Countdown_Timer_Website::visible($saved)) return '';
        $schedule = $saved['schedule_mode'] ?? 'fixed';
        if (in_array($schedule, ['evergreen', 'shipping'], true)) {
            require_once __DIR__.'/class-email-countdown-timer-live.php';
            return Email_Countdown_Timer_Website::wrap(Email_Countdown_Timer_Live::render($id, $saved), $saved);
        }
        $alt = Email_Countdown_Timer_Config::alt($timers[$id] ?? [], __('Countdown', 'tickloom-countdown-timers'));
        $base = add_query_arg(['ecd_action'=>'render', 'ecd'=>$id, 'mode'=>'anim'], home_url('/'));
        wp_enqueue_script('ecd-refresh', plugins_url('assets/countdown.js', EMAIL_COUNTDOWN_TIMER_FILE), [], self::VERSION, true);
        if (!is_admin() && '1' === get_option(Email_Countdown_Timer_Data_Settings::DATALAYER_OPTION, '0')) {
            wp_enqueue_script('email-countdown-timer-datalayer', plugins_url('assets/timer-datalayer.js', EMAIL_COUNTDOWN_TIMER_FILE), [], self::VERSION, true);
        }
        $layer = !is_admin() && '1' === get_option(Email_Countdown_Timer_Data_Settings::DATALAYER_OPTION, '0') ? ' data-ecd-layer-id="'.esc_attr($id).'"' : '';
        $html = sprintf('<img class="email-countdown-timer-image" loading="eager" data-no-lazy="1" referrerpolicy="no-referrer" id="%s" src="%s" data-ecd-src="%s" alt="%s" style="display:block; max-width:100%%; height:auto;"%s>',
            esc_attr(wp_unique_id('ecd_')), esc_url(add_query_arg('_t', time(), $base)), esc_url($base), esc_attr($alt), $layer);
        require_once __DIR__.'/class-email-countdown-timer-embed.php';
        return Email_Countdown_Timer_Website::wrap(Email_Countdown_Timer_Embed::reserve($html, $saved), $saved);
    }
    private function isImageRequest(): bool {
        return Email_Countdown_Timer_Config::public_action() === 'render';
    }
    public function listenForImageRequest(): void {
        if (!$this->isImageRequest()) return;
        // Do not spin forever on a non-removable output buffer.
        while (ob_get_level() > 0) {
            $status = ob_get_status();
            if (!(($status['flags'] ?? 0) & PHP_OUTPUT_HANDLER_REMOVABLE)) break;
            ob_end_clean();
        }
        $method = Email_Countdown_Timer_Config::request_method('GET');
        if (!in_array($method, ['GET','HEAD'], true)) {
            header('Allow: GET, HEAD');
            $this->pixel(405, false);
            exit;
        }
        try { $this->generateImage($method === 'HEAD'); }
        catch (Throwable $e) { $this->pixel(503, $method === 'HEAD'); }
        exit;
    }
    private function cacheKey(string $id, string $format): string {
        // One reusable slot per timer/format, not new DB rows every 15 seconds.
        return 'ecd_v1211_'.hash('sha256', $id.'|'.$format);
    }
    /** Keep WebP an explicit opt-in; weights and specific exclusions precede wildcards. */
    private static function prefersWebp(string $accept): bool {
        $qualities = ['image/webp'=>null, 'image/png'=>null, 'image/*'=>null, '*/*'=>null];
        foreach (explode(',', strtolower($accept)) as $range) {
            $parts = explode(';', $range);
            $media = trim(array_shift($parts));
            if (!array_key_exists($media, $qualities)) continue;
            $quality = 1000;
            foreach ($parts as $parameter) {
                $pair = explode('=', $parameter, 2);
                if (trim($pair[0]) !== 'q') continue;
                $value = trim($pair[1] ?? '');
                $weight = preg_match('/^(?:0(?:\.[0-9]{0,3})?|1(?:\.0{0,3})?)$/D', $value)
                    ? (int)round((float)$value * 1000) : 0;
                // Ambiguous duplicate weights/ranges retain the stricter preference.
                $quality = min($quality, $weight);
            }
            $qualities[$media] = $qualities[$media] === null ? $quality : min($qualities[$media], $quality);
        }
        $webp = $qualities['image/webp'] ?? 0;
        $png = $qualities['image/png'] ?? $qualities['image/*'] ?? $qualities['*/*'] ?? 0;
        // Preserve PNG fallback and the existing WebP tie-break; never opt in via */* alone.
        return $webp > 0 && $webp >= $png;
    }
    private function generateImage(bool $head = false, ?int $now = null): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput -- request_id checks type and length and applies unslashing and sanitize_title for legacy IDs.
        $id = Email_Countdown_Timer_Config::request_id($_GET['ecd'] ?? null);
        $timers = $this->getTimers();
        if ($id === '' || !isset($timers[$id])) { $this->pixel(404, $head); return; }
        $imageInput = $timers[$id];
        // HTML-only metadata must not break binary validation or partition image caches.
        unset($imageInput['alt']);
        try { $config = Email_Countdown_Timer_Config::normalize($imageInput); }
        catch (InvalidArgumentException $e) { $this->pixel(422, $head); return; }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only image endpoint; values are normalized, no user session or state change.
        $mode = isset($_GET['mode']) && is_string($_GET['mode']) ? sanitize_text_field(wp_unslash($_GET['mode'])) : '';
        if (($config['schedule_mode'] ?? '') === 'shipping') {
            if ($head && $mode === 'static') {
                $clock = $now ?? time();
                $shipping = Email_Countdown_Timer_Config::shipping_state($config, $clock);
                $local_cutoff = (new DateTimeImmutable('@'.$shipping['until']))->setTimezone(new DateTimeZone($config['tz']));
                header('X-Tickloom-Shipping: '.implode('|', [$clock, $shipping['until'], (int)$shipping['active'], $local_cutoff->format(DATE_ATOM)]));
                $this->outputHeaders('png');
            } else {
                $this->pixel(404, $head);
            }
            return;
        }
        // Live text renews from an existing image HEAD response. No new public
        // route, payload, session or image generation is needed to roll over.
        if ($head && $mode === 'static' && in_array($config['schedule_mode'] ?? '', ['repeat', 'dates'], true)) {
            $clock = $now ?? time();
            $deadline = Email_Countdown_Timer_Config::deadline($config, $clock);
            $date = (new DateTimeImmutable('@'.$deadline))->setTimezone(new DateTimeZone($config['tz']));
            $rollover = Email_Countdown_Timer_Config::deadline($config, $deadline) > $deadline;
            header('X-Email-Countdown-Schedule: '.implode('|', [$deadline, $date->format(DATE_ATOM),
                $date->format('Y-m-d H:i:s P').' ('.$config['tz'].')', (int)$rollover, $clock]));
        }
        if (!function_exists('imagecreatetruecolor')) { $this->pixel(503, $head); return; }
        $endOnly = $mode === 'end';
        if (!$endOnly && ($config['schedule_mode'] ?? '') === 'evergreen') {
            $this->pixel(404, $head);
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Boolean presentation flag for public, read-only image requests.
        $transparent = ($endOnly || $mode === 'static') && isset($_GET['transparent']) && is_string($_GET['transparent']) && sanitize_text_field(wp_unslash($_GET['transparent'])) === '1';
        if ($transparent) $config['bg'] = null;
        // Explicit opt-in end-image output is independent of the visitor clock.
        // Missing/private/unavailable assets never become an ordinary countdown.
        if ($endOnly && Email_Countdown_Timer_End_Image::resolve((int)($config['expiry_image_id'] ?? 0)) === null) { $this->pixel(404, $head); return; }
        $fmt = in_array($mode, ['email','anim'], true) ? 'gif' : 'png';
        $accept = isset($_SERVER['HTTP_ACCEPT']) && is_string($_SERVER['HTTP_ACCEPT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_ACCEPT'])) : '';
        if ($fmt === 'png' && function_exists('imagewebp') && self::prefersWebp($accept)) $fmt = 'webp';
        if ($head) { $this->outputHeaders($fmt); return; }
        $requestedTime = $now ?? time();
        $deadline = Email_Countdown_Timer_Config::deadline($config, $requestedTime);
        $snapshotTime = Email_Countdown_Timer_Config::snapshot_time($config, $deadline, $requestedTime);
        $beforeSend = !$endOnly && $snapshotTime > $requestedTime;
        if ($beforeSend) header('X-Email-Countdown-Mode: static-before-send');
        $fixedTime = $endOnly ? $deadline : ($beforeSend ? $snapshotTime : $now);
        $now = $fixedTime ?? $requestedTime;
        [$signature, $bucket, $ending] = $this->imageState($config, $deadline, $now, $fmt);
        $key = $this->cacheKey($id, $fmt.($endOnly ? '-end' : '').($transparent ? '-transparent' : '').($beforeSend ? '-before-send' : ''));
        $blob = $this->cachedImage($key, $signature, $bucket);
        if ($blob !== null) { header('X-Email-Countdown-Cache: hit'); $this->outputImage($blob, $fmt); return; }
        require_once __DIR__.'/class-email-countdown-timer-render-lock.php';
        $attempt = Email_Countdown_Timer_Render_Lock::attempt($key, 1);
        $lock = $attempt['lock'];
        if ($lock === null) {
            if ($beforeSend) { $this->pixel(503, $head); return; }
            $this->staticFallback($config, $deadline, $fixedTime ?? time(), $fmt, $attempt['state']);
            return;
        }
        try {
            // Another process may have filled the slot while this request waited.
            $renderNow = $fixedTime ?? time();
            if (!$endOnly && in_array($config['schedule_mode'] ?? '', ['repeat', 'dates'], true)) {
                $deadline = Email_Countdown_Timer_Config::deadline($config, $renderNow);
            }
            [$signature, $bucket, $ending] = $this->imageState($config, $deadline, $renderNow, $fmt);
            $blob = $this->cachedImage($key, $signature, $bucket, true);
            if ($blob === null) {
                $renderer = new Email_Countdown_Timer_Renderer();
                $blob = $beforeSend ? $renderer->render_static($config, $deadline, $renderNow, $fmt)
                    : $renderer->render($config, $deadline, $renderNow, $fmt, $ending);
                if ($blob === '') {
                    // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Internal fixed error; the public controller returns only a fixed PNG with status 503.
                    throw new RuntimeException('Image generation or lock ownership failed.');
                }
                if (!$lock->owns()) {
                    $responseNow = $fixedTime ?? time();
                    // Ownership gates shared publication, not delivery of this request's
                    // already completed image. Never reuse a previous request's stale GIF.
                    if (self::completed_image_is_fresh($renderNow, $responseNow, $deadline)) {
                        header('X-Email-Countdown-Mode: uncached-lock-lost');
                        $this->outputImage($blob, $fmt);
                    } else {
                        $this->staticFallback($config, $deadline, $responseNow, $fmt, 'error');
                    }
                    return;
                }
                $cacheState = $this->storeImageCache($key, $signature, $bucket, $blob);
            } else { $cacheState = 'hit'; }
            header('X-Email-Countdown-Cache: '.$cacheState);
            $this->outputImage($blob, $fmt);
        } finally {
            $lock->release();
        }
    }
    private function storeImageCache(string $key, string $signature, int $bucket, string $blob): string {
        $entry = ['signature'=>$signature, 'bucket'=>$bucket, 'data'=>base64_encode($blob)];
        $bytes = strlen(serialize($entry));
        // Optional host limit, including the base64/envelope overhead. Zero keeps
        // existing cache behavior; the image and animation budgets are unchanged.
        $limit = apply_filters('email_countdown_timer_cache_entry_max_bytes', 0);
        $limit = is_int($limit) && $limit > 0 ? $limit : 0;
        if ($limit > 0 && $bytes > $limit) {
            $state = 'too-large';
        } elseif (set_transient($key, $entry, 60)) {
            $state = 'stored';
        } else {
            // WordPress can return false for an unchanged value. Verify the exact
            // entry with a backend read before calling this a persistence failure.
            try { $retained = $this->cachedImage($key, $signature, $bucket, true) === $blob; }
            catch (Throwable $e) { $retained = false; }
            $state = $retained ? 'retained' : 'write-failed';
        }
        // Fixed state and byte counts only: no IDs, labels, paths or visitor data.
        // Nothing is persisted or sent by this hook unless the host adds a handler.
        do_action('email_countdown_timer_image_cache_result', $state, $bytes, $limit);
        return $state;
    }
    private function imageState(array $config, int $deadline, int $now, string $format): array {
        $font = Email_Countdown_Timer_Config::fontPath($config['font']);
        $imageConfig = $config;
        unset($imageConfig['alt']);
        $endID = (int)($config['expiry_image_id'] ?? 0);
        $ending = $endID > 0 && ($now >= $deadline || ($format === 'gif' && class_exists('Imagick') && $deadline - $now < 60))
            ? Email_Countdown_Timer_End_Image::resolve($endID) : null;
        $expired = $endID > 0 && $now >= $deadline;
        // A pre-deadline hit must never hide the end image within the same time bucket.
        $signature = hash('sha256', serialize([$imageConfig, $deadline, $format, $font, $font ? filemtime($font) : 0, class_exists('Imagick'), self::VERSION, $expired, $ending]));
        return [$signature, $expired && $ending !== null ? -1 : intdiv($now, 15), $ending];
    }
    private static function completed_image_is_fresh(int $started, int $now, int $deadline): bool {
        // Same freshness interval, no clock rollback, and no crossed campaign deadline.
        return $now >= $started && intdiv($now, 15) === intdiv($started, 15)
            && !($started < $deadline && $now >= $deadline);
    }
    private function staticFallback(array $config, int $deadline, int $now, string $format, string $reason): void {
        // One current frame, never a stale animation or an unprotected 60-frame job.
        // Do not cache it in the animated slot or change the requested MIME type.
        [, , $ending] = $this->imageState($config, $deadline, $now, $format);
        $blob = (new Email_Countdown_Timer_Renderer())->render_static($config, $deadline, $now, $format, $ending);
        $reason = in_array($reason, ['busy','unsupported','error'], true) ? $reason : 'error';
        header('X-Email-Countdown-Mode: static-'.$reason);
        $this->outputImage($blob, $format);
    }
    private function cachedImage(string $key, string $signature, int $bucket, bool $fresh = false): ?string {
        if ($fresh && wp_using_ext_object_cache()) {
            // Force a backend read rather than reuse this request's earlier miss.
            $cache = wp_cache_get($key, 'transient', true);
        } else {
            if ($fresh) {
                // TTL transients are non-autoloaded. Invalidate only Options API
                // lookup caches; never delete another process's persistent image.
                wp_cache_delete('_transient_'.$key, 'options');
                wp_cache_delete('_transient_timeout_'.$key, 'options');
                wp_cache_delete('notoptions', 'options');
            }
            $cache = get_transient($key);
        }
        if (is_array($cache) && ($cache['signature'] ?? '') === $signature && ($cache['bucket'] ?? -1) === $bucket && is_string($cache['data'] ?? null)) {
            $blob = base64_decode($cache['data'], true);
            if ($blob !== false && $blob !== '') return $blob;
        }
        return null;
    }
    private function outputImage(string $blob, string $format): void {
        $this->outputHeaders($format);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary encoder output only; HTML escaping corrupts images. The response has an image MIME type and nosniff.
        echo $blob;
    }
    private function pixel(int $status, bool $head): void {
        status_header($status);
        $this->outputHeaders('png');
        if ($status === 503) header('Retry-After: 15');
        if (!$head) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Decoded hardcoded transparent PNG bytes, never user input.
            echo base64_decode(self::PIXEL);
        }
    }
    private function outputHeaders(string $ext): void {
        $types = ['webp'=>'image/webp', 'gif'=>'image/gif', 'png'=>'image/png'];
        header('Content-Type: '.$types[$ext]);
        header('Cache-Control: no-cache, no-store, must-revalidate, no-transform');
        header('X-Content-Type-Options: nosniff');
        header('Vary: Accept', false);
    }
}
