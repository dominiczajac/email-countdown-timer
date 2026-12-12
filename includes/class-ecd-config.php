<?php
/** Validation shared by admin writes and public rendering. */
if (!defined('ABSPATH')) exit;
final class Email_Countdown_Timer_Config {
    public const TIMING_DEFAULTS = ['schedule_mode'=>'fixed', 'repeat_every_days'=>7, 'deadline_list'=>'', 'duration_minutes'=>60,
        'shipping_cutoff'=>'14:00', 'shipping_days'=>'1,2,3,4,5', 'shipping_holidays'=>'', 'shipping_exceptions'=>'', 'shipping_closed_text'=>''];
    private static function invalid(string $message): never {
        // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plain internal exception; the controller escapes messages once at wp_die, while image requests return only a fixed error PNG.
        throw new InvalidArgumentException($message);
    }
    public static function text(array $input, string $key, string $default = ''): string {
        return isset($input[$key]) && is_scalar($input[$key]) ? (string)$input[$key] : $default;
    }
    public static function id(string $id): string {
        return strlen($id) <= 200 ? sanitize_title($id) : '';
    }
    /** Sanitize an unslashed request ID with the same slug rules as stored timers. */
    public static function request_id(mixed $value, bool $canonical = false): string {
        if (!is_string($value)) return '';
        $value = wp_unslash($value);
        $id = self::id($value);
        return !$canonical || $value === $id ? $id : '';
    }
    public static function request_method(string $default = ''): string {
        return isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD'])
            ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : $default;
    }
    public static function public_action(): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only routing only.
        $action = isset($_GET['ecd_action']) && is_string($_GET['ecd_action']) ? sanitize_text_field(wp_unslash($_GET['ecd_action'])) : '';
        return in_array($action, ['render', 'frame'], true) ? $action : '';
    }
    public static function normalize(array $input): array {
        $defaults = ['deadline'=>'', 'tz'=>'Europe/Warsaw', 'bg'=>'#FFFFFF', 'dc'=>'#000000', 'lc'=>'#666666',
            'font'=>'', 'size_digit'=>40, 'size_label'=>12, 'hide_days'=>0, 'label_d'=>'Days', 'label_h'=>'Hours',
            'label_m'=>'Minutes', 'label_s'=>'Seconds', 'fixed_width'=>0];
        $c = [];
        foreach ($defaults as $key=>$default) {
            $value = $input[$key] ?? $default;
            if (!is_scalar($value)) {
                self::invalid(sprintf( /* translators: %s: internal field name. */ __('Invalid field type: %s', 'tickloom-countdown-timers'), $key));
            }
            $c[$key] = is_string($default) ? sanitize_text_field((string)$value) : $value;
        }
        foreach (['size_digit'=>[1,200], 'size_label'=>[1,100], 'fixed_width'=>[0,4000]] as $key=>$range) {
            $value = filter_var($c[$key], FILTER_VALIDATE_INT);
            if ($value === false || $value < $range[0] || $value > $range[1]) {
                self::invalid(sprintf( /* translators: %s: internal field name. */ __('Value outside the safe range: %s', 'tickloom-countdown-timers'), $key));
            }
            $c[$key] = $value;
        }
        $c['hide_days'] = empty($c['hide_days']) ? 0 : 1;
        foreach (['bg','dc','lc'] as $key) {
            $c[$key] = sanitize_hex_color($c[$key]);
            if (!$c[$key]) {
                self::invalid(sprintf( /* translators: %s: internal field name. */ __('Invalid color: %s', 'tickloom-countdown-timers'), $key));
            }
        }
        foreach (['label_d','label_h','label_m','label_s'] as $key) {
            if (strlen($c[$key]) > 256) self::invalid(__('Label is too long (maximum 256 bytes).', 'tickloom-countdown-timers'));
        }
        if ($c['tz'] === '') $c['tz'] = 'Europe/Warsaw';
        $c += self::timing($input);
        self::deadline($c);
        // Reject traversal, including a symlink escaping the font directory. Missing fonts retain the legacy fallback.
        if ($c['font'] !== '' && !Email_Countdown_Timer_Fonts::is_bundled($c['font']) && (basename($c['font']) !== $c['font'] || strpos($c['font'], '\\') !== false ||
            !preg_match('/\.(ttf|otf)$/i', $c['font']))) {
            self::invalid(__('Invalid font filename.', 'tickloom-countdown-timers'));
        }
        // Alternative text is HTML metadata, never a renderer parameter. Preserve
        // absence in legacy records and distinguish it from an explicitly empty value.
        if (array_key_exists('alt', $input)) {
            if (!is_string($input['alt']) || strlen($input['alt']) > 1000) {
                self::invalid(__('Use plain alternative text (maximum 1000 bytes).', 'tickloom-countdown-timers'));
            }
            $c['alt'] = sanitize_text_field($input['alt']);
        }
        // Optional attachment metadata is additive; old saved records remain unchanged.
        if (array_key_exists('expiry_image_id', $input)) {
            try { $c['expiry_image_id'] = Email_Countdown_Timer_End_Image::id($input['expiry_image_id']); }
            catch (InvalidArgumentException $e) { self::invalid(__('Choose a valid end image attachment ID.', 'tickloom-countdown-timers')); }
        }
        if (array_key_exists('coupon_id', $input) && self::text($input, 'coupon_id') !== '' && self::text($input, 'coupon_id') !== '0') {
            $coupon = filter_var(self::text($input, 'coupon_id'), FILTER_VALIDATE_INT);
            if ($coupon === false || $coupon < 1 || !in_array($c['schedule_mode'] ?? 'fixed', ['fixed','sent'], true)) {
                self::invalid(__('A WooCommerce coupon requires a fixed deadline or a planned send time and a valid coupon ID.', 'tickloom-countdown-timers'));
            }
            $c['coupon_id'] = $coupon;
        }
        return $c;
    }
    public static function alt(array $config, string $fallback): string {
        return array_key_exists('alt', $config) && is_string($config['alt']) && strlen($config['alt']) <= 1000
            ? sanitize_text_field($config['alt']) : $fallback;
    }
    /** Keep fixed timer records compatible and store only the selected timing mode. */
    public static function timing(array $input): array {
        if (isset($input['schedule_mode']) && !is_string($input['schedule_mode'])) {
            self::invalid(__('Choose one of the available timing modes.', 'tickloom-countdown-timers'));
        }
        $mode = self::text($input, 'schedule_mode', 'fixed');
        if ($mode === 'fixed') return [];
        if (!in_array($mode, ['repeat', 'dates', 'evergreen', 'sent', 'shipping'], true)) {
            self::invalid(__('Choose one of the available timing modes.', 'tickloom-countdown-timers'));
        }
        $timing = ['schedule_mode'=>$mode];
        if ($mode === 'shipping') return $timing + self::shipping_settings($input);
        if ($mode === 'dates') {
            $list = self::text($input, 'deadline_list');
            if (strlen($list) > 1024 || substr_count($list, ',') >= 32) {
                self::invalid(__('Enter up to 32 dates separated by commas.', 'tickloom-countdown-timers'));
            }
            $dates = [];
            $zone = self::text($input, 'tz') ?: 'Europe/Warsaw';
            foreach (array_map('trim', explode(',', $list)) as $date) {
                $dates[self::local_date($date, $zone)->getTimestamp()] ??= $date;
            }
            return $timing + ['deadline_list'=>implode(', ', $dates)];
        }
        $key = $mode === 'repeat' ? 'repeat_every_days' : 'duration_minutes';
        $limit = $mode === 'repeat' ? 365 : 43200;
        $amount = filter_var(self::text($input, $key), FILTER_VALIDATE_INT);
        if ($amount === false || $amount < 1 || $amount > $limit) {
            self::invalid($mode === 'repeat'
                ? __('Choose an interval of 1 to 365 calendar days.', 'tickloom-countdown-timers')
                : __('Choose a duration of 1 to 43200 minutes.', 'tickloom-countdown-timers'));
        }
        return $timing + [$key=>$amount];
    }

    public static function deadline(array $c, ?int $now = null): int {
        $now ??= time();
        $zone = self::text($c, 'tz') ?: 'Europe/Warsaw';
        $mode = self::text($c, 'schedule_mode', 'fixed');
        if ($mode === 'shipping') return self::shipping_state($c, $now)['until'];
        if ($mode === 'evergreen') return $now + (int) self::text($c, 'duration_minutes') * 60;
        if ($mode === 'dates') {
            $dates = array_map(static fn(string $value): int => self::local_date(trim($value), $zone)->getTimestamp(),
                explode(',', self::text($c, 'deadline_list')));
            sort($dates, SORT_NUMERIC);
            foreach ($dates as $date) {
                if ($date > $now) return $date;
            }
            return end($dates);
        }
        $anchor = self::local_date(self::text($c, 'deadline'), $zone);
        $stamp = $anchor->getTimestamp();
        if ($mode === 'sent') return $stamp + (int) self::text($c, 'duration_minutes') * 60;
        if ($mode !== 'repeat' || $now < $stamp) return $stamp;
        $interval = (int) self::text($c, 'repeat_every_days');
        if ($interval < 1 || $interval > 365) self::invalid(__('Choose an interval of 1 to 365 calendar days.', 'tickloom-countdown-timers'));
        $today = (new DateTimeImmutable('@'.$now))->setTimezone($anchor->getTimezone());
        $days = (int) $anchor->setTime(12, 0)->diff($today->setTime(12, 0))->days;
        $offset = intdiv($days, $interval) * $interval;
        $candidate = $anchor->modify('+'.$offset.' days')->getTimestamp();
        return $candidate > $now ? $candidate : $anchor->modify('+'.($offset+$interval).' days')->getTimestamp();
    }

    private static function shipping_settings(array $input): array {
        $clock = '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D';
        $cutoff = self::text($input, 'shipping_cutoff', '14:00');
        $days_field = trim(self::text($input, 'shipping_days', '1,2,3,4,5'));
        $days = strlen($days_field) <= 20 ? preg_split('/\s*,\s*/', $days_field) : [];
        if (!preg_match($clock, $cutoff) || !$days || count($days) > 7 || array_diff($days, ['1','2','3','4','5','6','7'])) {
            self::invalid(__('Enter a valid shipping cutoff and at least one weekday (1 to 7, separated by commas).', 'tickloom-countdown-timers'));
        }
        $lists = [];
        foreach (['shipping_holidays', 'shipping_exceptions'] as $key) {
            $raw = trim(self::text($input, $key));
            if (strlen($raw) > 2048 || substr_count($raw, ',') >= 64) self::invalid(__('Enter at most 64 dates in each shipping list.', 'tickloom-countdown-timers'));
            $list = [];
            foreach ($raw === '' ? [] : preg_split('/\s*,\s*/', $raw) as $entry) {
                [$date, $special] = array_pad(explode('=', $entry, 2), 2, '');
                if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
                    || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]) || isset($list[$date])
                    || ($key === 'shipping_exceptions' ? !preg_match($clock, $special) : $entry !== $date)) {
                    self::invalid(__('Use unique YYYY-MM-DD holiday dates and YYYY-MM-DD=HH:MM for special shipping cutoffs.', 'tickloom-countdown-timers'));
                }
                $list[$date] = $entry;
            }
            ksort($list);
            $lists[$key] = implode(', ', $list);
        }
        $message = sanitize_text_field(self::text($input, 'shipping_closed_text'));
        if (strlen($message) > 240) self::invalid(__('Use up to 240 bytes for the after-cutoff message.', 'tickloom-countdown-timers'));
        $days = array_unique($days);
        sort($days, SORT_NUMERIC);
        return ['shipping_cutoff'=>$cutoff, 'shipping_days'=>implode(',', $days), 'shipping_closed_text'=>$message] + $lists;
    }

    /** Local wall-clock cutoff. Explicit exceptional hours override a closure or weekend. */
    public static function shipping_state(array $input, int $now): array {
        $c = self::shipping_settings($input);
        try {
            $zone = new DateTimeZone(self::text($input, 'tz') ?: 'Europe/Warsaw');
        } catch (Exception $error) {
            self::invalid(__('Invalid date or time zone.', 'tickloom-countdown-timers'));
        }
        $local = (new DateTimeImmutable('@'.$now))->setTimezone($zone);
        $today = $local->format('Y-m-d');
        $time = in_array($local->format('N'), explode(',', $c['shipping_days']), true)
            && !in_array($today, explode(', ', $c['shipping_holidays']), true) ? $c['shipping_cutoff'] : '';
        foreach (explode(', ', $c['shipping_exceptions']) as $exception) {
            if (str_starts_with($exception, $today.'=')) { $time = substr($exception, 11); break; }
        }
        $cutoff = $time === '' ? 0 : self::local_date($today.'T'.$time, $zone->getName())->getTimestamp();
        $active = $now < $cutoff;
        return ['active'=>$active, 'until'=>$active ? $cutoff : $local->modify('tomorrow')->setTime(0, 0)->getTimestamp()];
    }

    public static function snapshot_time(array $config, int $deadline, int $now): int {
        return ($config['schedule_mode'] ?? '') === 'sent'
            ? max($now, $deadline - (int) $config['duration_minutes'] * 60) : $now;
    }

    private static function local_date(string $text, string $zone): DateTimeImmutable {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(?::\d{2})?$/D', $text)) {
            self::invalid(__('Enter a specific deadline date and time.', 'tickloom-countdown-timers'));
        }
        try {
            $tz = new DateTimeZone($zone);
            $format = strlen($text) === 16 ? '!Y-m-d H:i' : '!Y-m-d H:i:s';
            $dt = DateTimeImmutable::createFromFormat($format, str_replace('T', ' ', $text), $tz);
            $errors = DateTimeImmutable::getLastErrors();
            if ($dt === false || ($errors !== false && ($errors['warning_count'] || $errors['error_count']))) {
                self::invalid(__('Invalid date.', 'tickloom-countdown-timers'));
            }
            return $dt;
        } catch (Exception $e) {
            self::invalid(__('Invalid date or time zone.', 'tickloom-countdown-timers'));
        }
    }
    public static function fontPath(string $font): ?string {
        return Email_Countdown_Timer_Fonts::path($font);
    }
    public static function labels(array $config): array {
        return ['d'=>$config['label_d'], 'h'=>$config['label_h'], 'm'=>$config['label_m'], 's'=>$config['label_s']];
    }
    public static function has_labels(array $labels): bool {
        return (bool)array_filter($labels, static fn(string $label): bool => $label !== '');
    }
    public static function fonts(): array {
        return Email_Countdown_Timer_Fonts::names();
    }
    public static function checkCanvas(int $width, int $height): void {
        if ($width < 1 || $height < 1 || $width > 4000 || $height > 1000 || $width*$height > 400000) {
            throw new RuntimeException('Canvas exceeds the pixel budget.');
        }
    }
}
