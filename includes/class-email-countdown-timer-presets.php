<?php
/** Copy-only administrator presets. Data is kept in a bounded, site-local option. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/class-email-countdown-timer-render-lock.php';

final class Email_Countdown_Timer_Presets {
    public const OPTION = 'email_countdown_timer_custom_presets';
    public const ACTION = 'email_countdown_timer_custom_preset';
    public const MAX_NAME_BYTES = 80;
    private const LIMIT = 30;
    private const FIELDS = array(
        'bg', 'dc', 'lc', 'font', 'size_digit', 'size_label', 'fixed_width', 'hide_days',
        'label_d', 'label_h', 'label_m', 'label_s',
    );

    public static function register(): void {
        add_action( 'wp_ajax_' . self::ACTION, array( self::class, 'handle_ajax' ) );
    }

    /** Return only well-formed records. Neither preset names nor IDs reach a timer. */
    public static function all(): array {
        $state = get_option( self::OPTION, array() );
        return is_array( $state ) ? self::records( $state ) : array();
    }

    private static function records( array $state ): array {
        $presets = array();
        foreach ( array_slice( $state, 0, self::LIMIT, true ) as $id => $record ) {
            if ( ! is_string( $id ) || ! self::valid_id( $id ) || ! is_array( $record )
                || ! is_string( $record['label'] ?? null ) || ! is_array( $record['settings'] ?? null ) ) {
                continue;
            }
            $name = self::name( $record['label'] );
            if ( '' === $name || self::id( $name ) !== $id ) {
                continue;
            }
            try {
                $presets[ $id ] = array( 'label' => $name, 'settings' => self::appearance( $record['settings'] ) );
            } catch ( InvalidArgumentException $exception ) {
                // A malformed option is never offered as a reusable preset.
            }
        }
        return $presets;
    }

    private static function valid_id( string $id ): bool {
        return 1 === preg_match( '/^custom-[a-f0-9]{24}$/D', $id );
    }

    private static function name( string $name ): string {
        if ( strlen( $name ) > self::MAX_NAME_BYTES ) {
            return '';
        }
        return trim( sanitize_text_field( $name ) );
    }

    private static function id( string $name ): string {
        // Persisted identifiers must not change with the current administrator's locale.
        $name = function_exists( 'remove_accents' ) ? remove_accents( $name, 'en_US' ) : $name;
        $name = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name, 'UTF-8' ) : strtolower( $name );
        return 'custom-' . substr( hash( 'sha256', $name ), 0, 24 );
    }

    /** The code-owned timing context only enables reuse of normal renderer validation. */
    public static function appearance( array $input ): array {
        $safe = array();
        foreach ( self::FIELDS as $field ) {
            $value = $input[ $field ] ?? null;
            if ( ! is_string( $value ) && ! is_int( $value ) ) {
                self::invalid( __( 'A preset needs all appearance and label fields.', 'tickloom-countdown-timers' ) );
            }
            $value = (string) $value;
            if ( strlen( $value ) > 256 ) {
                self::invalid( __( 'Use at most 256 bytes per appearance or label field.', 'tickloom-countdown-timers' ) );
            }
            $safe[ $field ] = sanitize_text_field( $value );
        }
        foreach ( array( 'bg', 'dc', 'lc' ) as $field ) {
            if ( ! str_starts_with( $safe[ $field ], '#' ) ) {
                $safe[ $field ] = '#' . $safe[ $field ];
            }
        }
        if ( ! in_array( $safe['hide_days'], array( '0', '1' ), true ) ) {
            self::invalid( __( 'Choose whether to hide the days column.', 'tickloom-countdown-timers' ) );
        }
        $normalized = Email_Countdown_Timer_Config::normalize( $safe + array( 'deadline' => '2025-01-01T00:00:00', 'tz' => 'UTC' ) );
        return array_intersect_key( $normalized, $safe );
    }

    private static function invalid( string $message ): never {
        // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plain internal text becomes a JSON string and is displayed via textContent.
        throw new InvalidArgumentException( $message );
    }

    public static function handle_ajax(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'You are not allowed to manage timer presets.', 'tickloom-countdown-timers' ) ), 403 );
        }
        if ( 'POST' !== Email_Countdown_Timer_Config::request_method() ) {
            wp_send_json_error( array( 'message' => __( 'Use the timer editor to manage presets.', 'tickloom-countdown-timers' ) ), 405 );
        }
        if ( ! check_ajax_referer( self::ACTION, 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => __( 'The security check expired. Open the timer editor in a new tab to refresh it.', 'tickloom-countdown-timers' ) ), 403 );
        }

        $operation = self::field( 'operation', 8 );
        if ( 'save' === $operation ) {
            $input = array();
            foreach ( self::FIELDS as $field ) {
                $input[ $field ] = self::field( $field, 256 );
            }
            $name = self::field( 'preset_name', 256 );
            $result = null === $name ? self::error( __( 'Enter a preset name (up to 80 bytes).', 'tickloom-countdown-timers' ), 400 ) : self::save( $name, $input );
        } elseif ( 'remove' === $operation ) {
            $result = self::remove( self::field( 'preset_id', 31 ) ?? '' );
        } else {
            $result = self::error( __( 'Choose a valid preset action.', 'tickloom-countdown-timers' ), 400 );
        }
        if ( 200 !== $result['status'] ) {
            wp_send_json_error( $result['data'], $result['status'] );
        }
        wp_send_json_success( $result['data'] );
    }

    private static function field( string $field, int $max ): ?string {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Private helper called only by the authenticated, POST- and nonce-gated AJAX handler.
        if ( ! isset( $_POST[ $field ] ) || ! is_string( $_POST[ $field ] ) ) {
            return null;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Same gated handler; sanitize plain text and validate by field at the store boundary.
        $value = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
        return strlen( $value ) <= $max ? $value : null;
    }

    private static function error( string $message, int $status ): array {
        return array( 'data' => array( 'message' => $message ), 'status' => $status );
    }

    public static function save( string $name, array $input ): array {
        if ( strlen( $name ) > self::MAX_NAME_BYTES ) {
            return self::error( __( 'The preset name exceeds 80 bytes. Enter a shorter name.', 'tickloom-countdown-timers' ), 400 );
        }
        $name = self::name( $name );
        if ( '' === $name ) {
            return self::error( __( 'Enter a preset name.', 'tickloom-countdown-timers' ), 400 );
        }
        try {
            $settings = self::appearance( $input );
        } catch ( InvalidArgumentException $exception ) {
            return self::error( $exception->getMessage(), 400 );
        }
        if ( '' !== $settings['font'] && ! in_array( $settings['font'], Email_Countdown_Timer_Config::fonts(), true ) ) {
            return self::error( __( 'Choose an available font or use the default bitmap font before saving a preset.', 'tickloom-countdown-timers' ), 400 );
        }
        // Evaluate all four units with a representative deadline, not the timer's actual schedule.
        require_once __DIR__ . '/class-email-countdown-timer-admin.php';
        $errors = Email_Countdown_Timer_Admin::preflight( $settings + array( 'deadline' => gmdate( 'Y-m-d\TH:i:s', time() + 90061 ), 'tz' => 'UTC' ) );
        if ( $errors ) {
            return self::error( reset( $errors ), 400 );
        }
        $id = self::id( $name );
        return self::change( $id, array( 'label' => $name, 'settings' => $settings ) );
    }

    public static function remove( string $id ): array {
        if ( ! self::valid_id( $id ) ) {
            return self::error( __( 'Choose a saved preset to remove.', 'tickloom-countdown-timers' ), 400 );
        }
        return self::change( $id, null );
    }

    /** Serializes administrative read-modify-write so concurrent users cannot replace a preset. */
    private static function change( string $id, ?array $record ): array {
        $attempt = Email_Countdown_Timer_Render_Lock::attempt( 'admin-custom-presets', 1 );
        $lock = $attempt['lock'];
        if ( null === $lock ) {
            return self::error( 'busy' === $attempt['state']
                ? __( 'Another preset is being changed. Try again.', 'tickloom-countdown-timers' )
                : __( 'The database cannot safely save presets right now.', 'tickloom-countdown-timers' ), 503 );
        }
        try {
            // Refresh the one non-autoloaded option on explicit writes. Also forget a cached miss.
            wp_cache_delete( self::OPTION, 'options' );
            wp_cache_delete( 'notoptions', 'options' );
            $state = get_option( self::OPTION, array() );
            if ( ! is_array( $state ) ) {
                return self::error( __( 'Stored presets are invalid. No change was made.', 'tickloom-countdown-timers' ), 500 );
            }
            if ( null !== $record ) {
                if ( array_key_exists( $id, $state ) ) {
                    return self::error( __( 'A preset already uses this name. Choose a different name.', 'tickloom-countdown-timers' ), 409 );
                }
                if ( count( $state ) >= self::LIMIT ) {
                    return self::error( __( 'You can save up to 30 presets. Remove one before adding another.', 'tickloom-countdown-timers' ), 409 );
                }
                $state[ $id ] = $record;
            } elseif ( ! array_key_exists( $id, $state ) ) {
                return self::error( __( 'This preset no longer exists.', 'tickloom-countdown-timers' ), 404 );
            } else {
                unset( $state[ $id ] );
            }
            if ( ! $lock->owns() || ! update_option( self::OPTION, $state, false ) ) {
                return self::error( __( 'The database could not save the preset change.', 'tickloom-countdown-timers' ), 503 );
            }
            return array( 'data' => array( 'id' => $id, 'preset' => $record, 'message' => null !== $record
                ? __( 'Preset saved. The timer was not saved.', 'tickloom-countdown-timers' )
                : __( 'Preset removed. Existing timers were not changed.', 'tickloom-countdown-timers' ) ), 'status' => 200 );
        } finally {
            $lock->release();
        }
    }
}
