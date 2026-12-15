<?php
/** Lightweight, server-rendered administration. No public endpoint is added. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/admin-suite.php';
require_once __DIR__ . '/admin-design-preview.php';
require_once __DIR__ . '/class-email-countdown-timer-website.php';
require_once __DIR__ . '/class-email-countdown-timer-presets.php';

final class Email_Countdown_Timer_Admin {
    private const OPTION = 'easy_countdown_timers';
    private static array $screens = array();
    private static ?array $pending = null;

    public static function add_screen( $hook ): void {
        if ( is_string( $hook ) && '' !== $hook ) {
            self::$screens[] = $hook;
        }
    }

    public static function enqueue( string $hook ): void {
        if ( 'index.php' === $hook && current_user_can( 'manage_options' ) ) {
            wp_enqueue_script( 'email-countdown-timer-admin', plugins_url( 'assets/admin.js', EMAIL_COUNTDOWN_TIMER_FILE ), array( 'wp-a11y' ), EMAIL_COUNTDOWN_TIMER_VERSION, true );
            return;
        }
        if ( ! in_array( $hook, self::$screens, true ) ) {
            return;
        }
        // The WordPress media UI belongs only on the timer editor, never the list/front end.
        if ( 'editor' === self::state()['view'] && current_user_can( 'upload_files' ) && function_exists( 'wp_enqueue_media' ) ) {
            wp_enqueue_media();
            wp_enqueue_script( 'easy-countdown-end-image', plugins_url( 'assets/end-image.js', EMAIL_COUNTDOWN_TIMER_FILE ), array( 'media-views', 'quicktags', 'wp-a11y' ), EMAIL_COUNTDOWN_TIMER_VERSION, true );
        }
        if ( 'editor' === self::state()['view'] ) {
            Email_Countdown_Timer_Design_Preview::assets();
        }
        wp_enqueue_style( 'email-countdown-timer-admin', plugins_url( 'assets/admin.css', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION );
        wp_enqueue_script( 'email-countdown-timer-admin', plugins_url( 'assets/admin.js', EMAIL_COUNTDOWN_TIMER_FILE ), array( 'wp-a11y' ), EMAIL_COUNTDOWN_TIMER_VERSION, true );
    }

    public static function url( array $args = array() ): string {
        $query = array( 'page' => Email_Countdown_Timer_Plugin::MENU_PAGE ) + $args;
        return admin_url( 'admin.php' ) . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
    }

    /** Opaque suggestions never derive a public ID from an administrator's private name. */
    public static function suggested_id(): string {
        $timers = get_option( self::OPTION, array() );
        for ( $attempt = 0; $attempt < 10; ++$attempt ) {
            $id = 'timer-' . substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 12 );
            if ( ! is_array( $timers ) || ! array_key_exists( $id, $timers ) ) {
                return $id;
            }
        }
        // Leave the required field editable rather than guessing an occupied ID.
        return '';
    }

    /** Names are administrator-only metadata, never alt text or renderer input. */
    public static function campaign_name( array $config ): string {
        $name = $config['campaign_name'] ?? '';
        return is_string( $name ) && strlen( $name ) <= 200 ? sanitize_text_field( $name ) : '';
    }

    public static function display_name( array $config, string $id = '', array $collisions = array() ): string {
        $name = self::campaign_name( $config );
        if ( '' !== $name && '' !== $id && isset( $collisions[ self::name_key( $name ) ] ) ) return $name . ' (' . $id . ')';
        return '' !== $name ? $name : ( '' !== $id ? sprintf( /* translators: %s: existing unnamed timer identifier. */ __( 'Unnamed timer (%s)', 'tickloom-countdown-timers' ), $id ) : __( 'Unnamed timer', 'tickloom-countdown-timers' ) );
    }

    /** Compute once per view, including archived records, without changing saved data. */
    public static function name_collisions( array $timers ): array {
        $counts = array();
        foreach ( $timers as $timer ) {
            if ( ! is_array( $timer ) ) continue;
            $key = self::name_key( self::campaign_name( $timer ) );
            if ( '' !== $key ) $counts[ $key ] = ( $counts[ $key ] ?? 0 ) + 1;
        }
        return array_filter( $counts, static fn( $count ) => $count > 1 );
    }

    private static function name_key( string $name ): string {
        $name = trim( $name );
        if ( function_exists( 'remove_accents' ) ) $name = remove_accents( $name );
        return function_exists( 'mb_strtolower' ) ? mb_strtolower( $name, 'UTF-8' ) : strtolower( $name );
    }

    public static function defaults( bool $new_timer = true ): array {
        // New campaigns use the included font only when FreeType can render it.
        // Saved campaigns keep their original selection and missing values.
        $included = $new_timer && function_exists( 'imagettftext' ) && function_exists( 'imagettfbbox' )
            && null !== Email_Countdown_Timer_Config::fontPath( Email_Countdown_Timer_Fonts::BUNDLED_CHOICE );
        return array( 'deadline' => wp_date( 'Y-12-31\T23:59:59' ), 'tz' => $new_timer ? wp_timezone_string() : 'Europe/Warsaw',
            'bg' => '#FFFFFF', 'dc' => '#000000', 'lc' => '#666666', 'font' => $included ? Email_Countdown_Timer_Fonts::BUNDLED_CHOICE : '',
            'size_digit' => 40, 'size_label' => 12, 'fixed_width' => 0, 'hide_days' => 0,
            'label_d' => 'Days', 'label_h' => 'Hours', 'label_m' => 'Minutes', 'label_s' => 'Seconds', 'alt' => 'Countdown', 'expiry_image_id' => 0 )
            + Email_Countdown_Timer_Config::TIMING_DEFAULTS + array( 'coupon_id' => 0 );
    }

    /** Code-owned styles, shared by quick creation and explicit editor buttons. */
    public static function presets(): array {
        return array(
            'classic' => array( 'label' => __( 'Classic', 'tickloom-countdown-timers' ), 'bg' => '#FFFFFF', 'dc' => '#111827', 'lc' => '#475569', 'font' => Email_Countdown_Timer_Fonts::BUNDLED_CHOICE ),
            'midnight' => array( 'label' => __( 'Midnight', 'tickloom-countdown-timers' ), 'bg' => '#111827', 'dc' => '#F9FAFB', 'lc' => '#CBD5E1', 'font' => Email_Countdown_Timer_Fonts::IBM_PLEX_MONO ),
            'ocean' => array( 'label' => __( 'Ocean', 'tickloom-countdown-timers' ), 'bg' => '#F8FAFC', 'dc' => '#1D4ED8', 'lc' => '#334155', 'font' => Email_Countdown_Timer_Fonts::BARLOW_CONDENSED ),
            'warm' => array( 'label' => __( 'Warm', 'tickloom-countdown-timers' ), 'bg' => '#FFF7ED', 'dc' => '#9A3412', 'lc' => '#713F12', 'font' => Email_Countdown_Timer_Fonts::CRIMSON_TEXT ),
            'christmas' => array( 'label' => __( 'Christmas', 'tickloom-countdown-timers' ), 'bg' => '#FFF5F5', 'dc' => '#991B1B', 'lc' => '#166534', 'font' => Email_Countdown_Timer_Fonts::CRIMSON_TEXT ),
            'new-year' => array( 'label' => __( 'New Year', 'tickloom-countdown-timers' ), 'bg' => '#111827', 'dc' => '#FDE68A', 'lc' => '#F9FAFB', 'font' => Email_Countdown_Timer_Fonts::IBM_PLEX_MONO ),
            'easter' => array( 'label' => __( 'Easter', 'tickloom-countdown-timers' ), 'bg' => '#F5F3FF', 'dc' => '#6D28D9', 'lc' => '#166534', 'font' => Email_Countdown_Timer_Fonts::BARLOW_CONDENSED ),
            'valentines' => array( 'label' => __( "Valentine's Day", 'tickloom-countdown-timers' ), 'bg' => '#FFF1F2', 'dc' => '#9F1239', 'lc' => '#831843', 'font' => Email_Countdown_Timer_Fonts::CRIMSON_TEXT ),
            'halloween' => array( 'label' => __( 'Halloween', 'tickloom-countdown-timers' ), 'bg' => '#1C1917', 'dc' => '#FDBA74', 'lc' => '#F5F5F4', 'font' => Email_Countdown_Timer_Fonts::BARLOW_CONDENSED ),
            'black-friday' => array( 'label' => __( 'Black Friday', 'tickloom-countdown-timers' ), 'bg' => '#09090B', 'dc' => '#FAFAFA', 'lc' => '#FACC15', 'font' => Email_Countdown_Timer_Fonts::BARLOW_CONDENSED_BLACK ),
            'birthday' => array( 'label' => __( 'Birthday', 'tickloom-countdown-timers' ), 'bg' => '#FDF4FF', 'dc' => '#86198F', 'lc' => '#1D4ED8', 'font' => Email_Countdown_Timer_Fonts::BARLOW_CONDENSED ),
            'wedding' => array( 'label' => __( 'Wedding', 'tickloom-countdown-timers' ), 'bg' => '#FFFBEB', 'dc' => '#78350F', 'lc' => '#3F6212', 'font' => Email_Countdown_Timer_Fonts::CRIMSON_TEXT ),
        );
    }

    /** Preset typography stays usable on hosts without the required FreeType face. */
    public static function preset_font( array $preset ): string {
        $font = $preset['font'] ?? '';
        return is_string( $font ) && Email_Countdown_Timer_Fonts::is_bundled( $font )
            && function_exists( 'imagettftext' ) && function_exists( 'imagettfbbox' )
            && null !== Email_Countdown_Timer_Config::fontPath( $font ) ? $font : '';
    }

    /** Output labels are saved data, independent of translations of the admin UI. */
    public static function label_presets(): array {
        return array(
            'en' => array( 'label' => __( 'English', 'tickloom-countdown-timers' ), 'labels' => array( 'label_d' => 'Days', 'label_h' => 'Hours', 'label_m' => 'Minutes', 'label_s' => 'Seconds' ) ),
            'pl' => array( 'label' => __( 'Polish', 'tickloom-countdown-timers' ), 'labels' => array( 'label_d' => 'Dni', 'label_h' => 'Godzin', 'label_m' => 'Minut', 'label_s' => 'Sekund' ) ),
            'de' => array( 'label' => __( 'German', 'tickloom-countdown-timers' ), 'labels' => array( 'label_d' => 'Tage', 'label_h' => 'Stunden', 'label_m' => 'Minuten', 'label_s' => 'Sekunden' ) ),
            'es' => array( 'label' => __( 'Spanish', 'tickloom-countdown-timers' ), 'labels' => array( 'label_d' => 'Días', 'label_h' => 'Horas', 'label_m' => 'Minutos', 'label_s' => 'Segundos' ) ),
            'fr' => array( 'label' => __( 'French', 'tickloom-countdown-timers' ), 'labels' => array( 'label_d' => 'Jours', 'label_h' => 'Heures', 'label_m' => 'Minutes', 'label_s' => 'Secondes' ) ),
        );
    }

    /** One native POST form for the timer list and dashboard; no JavaScript required. */
    public static function quick_create_form( string $prefix = 'ect-quick' ): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $quick = self::defaults();
        $custom_presets = Email_Countdown_Timer_Presets::all();
        ?>
        <form id="<?php echo esc_attr( $prefix ); ?>-create" method="post" action="<?php echo esc_url( Email_Countdown_Timer_Admin::url( array( 'view' => 'new' ) ) ); ?>">
            <input type="hidden" name="ecd_action" value="email_countdown_timer_save">
            <input type="hidden" name="original_id" value="">
            <input type="hidden" name="creation_mode" value="quick">
            <input type="hidden" name="website_hide_expired" value="1">
            <input type="hidden" name="name_workflow" value="1">
            <?php wp_nonce_field( 'email_countdown_timer_admin' ); ?>
            <div class="ect-two-fields">
                <div class="ect-field"><label for="<?php echo esc_attr( $prefix ); ?>-name"><?php echo esc_html__( 'Timer name', 'tickloom-countdown-timers' ); ?></label>
                    <input id="<?php echo esc_attr( $prefix ); ?>-name" name="campaign_name" class="widefat" type="text" required maxlength="200" aria-describedby="<?php echo esc_attr( $prefix ); ?>-name-help">
                    <p class="description" id="<?php echo esc_attr( $prefix ); ?>-name-help"><?php echo esc_html__( 'For your administration only. Not used in public images, embeds or the generated ID. Up to 200 bytes.', 'tickloom-countdown-timers' ); ?></p></div>
                <input id="<?php echo esc_attr( $prefix ); ?>-id" name="timer_id" type="hidden" value="">
                <div class="ect-field"><label for="<?php echo esc_attr( $prefix ); ?>-deadline"><?php echo esc_html__( 'Deadline', 'tickloom-countdown-timers' ); ?></label>
                    <input id="<?php echo esc_attr( $prefix ); ?>-deadline" name="deadline" class="widefat" type="datetime-local" required step="1" value="<?php echo esc_attr( $quick['deadline'] ); ?>"></div>
                <?php self::timezone_input( $prefix . '-tz', $quick['tz'] ); ?>
                <input type="hidden" data-ect-auto-timezone="<?php echo esc_attr( $prefix . '-tz' ); ?>">
                <div class="ect-field"><label for="<?php echo esc_attr( $prefix ); ?>-preset"><?php echo esc_html__( 'Countdown preset', 'tickloom-countdown-timers' ); ?></label>
                    <select id="<?php echo esc_attr( $prefix ); ?>-preset" name="appearance_preset" class="widefat" aria-describedby="<?php echo esc_attr( $prefix ); ?>-preset-help">
                        <?php foreach ( Email_Countdown_Timer_Admin::presets() as $email_countdown_timer_key => $email_countdown_timer_preset ) : ?>
                            <option value="<?php echo esc_attr( $email_countdown_timer_key ); ?>"><?php echo esc_html( $email_countdown_timer_preset['label'] ); ?></option>
                        <?php endforeach; ?>
                        <?php if ( $custom_presets ) : ?>
                            <optgroup label="<?php esc_attr_e( 'Saved presets', 'tickloom-countdown-timers' ); ?>">
                                <?php foreach ( $custom_presets as $preset_id => $custom ) : ?>
                                    <option value="<?php echo esc_attr( $preset_id ); ?>"><?php echo esc_html( $custom['label'] ); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select><p class="description" id="<?php echo esc_attr( $prefix ); ?>-preset-help"><?php echo esc_html__( 'Choose a built-in look or a saved preset. Saved presets also include your exact sizes and labels.', 'tickloom-countdown-timers' ); ?></p></div>
                <div class="ect-field"><label for="<?php echo esc_attr( $prefix ); ?>-language"><?php echo esc_html__( 'Countdown label language', 'tickloom-countdown-timers' ); ?></label>
                    <select id="<?php echo esc_attr( $prefix ); ?>-language" name="label_preset" class="widefat" aria-describedby="<?php echo esc_attr( $prefix ); ?>-language-help">
                        <?php foreach ( self::label_presets() as $language => $labels ) : ?>
                            <option value="<?php echo esc_attr( $language ); ?>"><?php echo esc_html( $labels['label'] ); ?></option>
                        <?php endforeach; ?>
                    </select><p class="description" id="<?php echo esc_attr( $prefix ); ?>-language-help"><?php echo esc_html__( 'Applies to built-in presets. Saved presets use their own labels. Accented labels need a font with those characters, such as included Lato with FreeType.', 'tickloom-countdown-timers' ); ?></p></div>
            </div>
            <div class="ect-inline"><button type="submit" class="button button-primary"><?php echo esc_html__( 'Create timer', 'tickloom-countdown-timers' ); ?></button>
                <a href="<?php echo esc_url( Email_Countdown_Timer_Admin::url( array( 'view' => 'new' ) ) ); ?>"><?php echo esc_html__( 'Open full editor', 'tickloom-countdown-timers' ); ?></a></div>
        </form>
        <?php
    }

    private static function timers(): array {
        $timers = get_option( self::OPTION, array() );
        return is_array( $timers ) ? array_filter( $timers, 'is_array' ) : array();
    }

    /** Administration metadata only; public rendering continues to use the record. */
    public static function archived( array $timer ): bool {
        return true === ( $timer['archived'] ?? false );
    }

    public static function register_dashboard_widget(): void {
        if ( current_user_can( 'manage_options' ) ) {
            wp_add_dashboard_widget( 'email_countdown_timer_quick_access', '<span><span class="dashicons dashicons-clock" aria-hidden="true"></span> ' . esc_html__( 'Tickloom Countdown Timers', 'tickloom-countdown-timers' ) . '</span>', array( self::class, 'render_dashboard_widget' ) );
        }
    }

    /** Native dashboard styles; timezone initialization only, without image generation. */
    public static function render_dashboard_widget(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $all_timers = self::timers();
        $collisions = self::name_collisions( $all_timers );
        $timers = array_filter( $all_timers, static fn( $timer, $id ) => ! self::archived( $timer ) && '' !== (string) $id && Email_Countdown_Timer_Config::id( (string) $id ) === (string) $id, ARRAY_FILTER_USE_BOTH );
        uksort( $timers, 'strnatcasecmp' );
        ?>
        <div id="email-countdown-timer-dashboard">
            <h3><?php echo esc_html__( 'Quick Create', 'tickloom-countdown-timers' ); ?></h3>
            <p><?php echo esc_html__( 'Create a timer from a color preset, then fine-tune it and copy your embeds in the full editor.', 'tickloom-countdown-timers' ); ?></p>
            <?php self::quick_create_form( 'ect-dashboard' ); ?>
            <h3><?php echo esc_html__( 'Edit an existing timer', 'tickloom-countdown-timers' ); ?></h3>
            <?php if ( empty( $timers ) ) : ?>
                <p><?php echo esc_html__( 'No timers yet. Create your first campaign above.', 'tickloom-countdown-timers' ); ?></p>
            <?php else : ?>
                <ul>
                    <?php foreach ( array_slice( $timers, 0, 5, true ) as $id => $timer ) : ?>
                        <li><a href="<?php echo esc_url( self::url( array( 'edit' => $id ) ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: campaign name or timer ID. */ __( 'Edit %s', 'tickloom-countdown-timers' ), self::display_name( $timer, (string) $id, $collisions ) ) ); ?>"><?php echo esc_html( self::display_name( $timer, (string) $id, $collisions ) ); ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <p class="description"><?php echo esc_html__( 'Up to five timers are shown in ID order. Open All timers to search or edit any campaign.', 'tickloom-countdown-timers' ); ?></p>
            <?php endif; ?>
            <p><a href="<?php echo esc_url( self::url() ); ?>"><?php echo esc_html__( 'All timers', 'tickloom-countdown-timers' ); ?></a></p>
        </div>
        <?php
    }

    private static function posted( string $key, string $default = '' ): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Called only after capability, method and nonce checks.
        return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? substr( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ), 0, 4096 ) : $default;
    }

    /** Render a draft with the existing glyph and image renderers without saving a timer. */
    public static function design_preview(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to preview timers.', 'tickloom-countdown-timers' ), '', array( 'response' => 403 ) );
        }
        if ( 'POST' !== Email_Countdown_Timer_Config::request_method() ) {
            wp_die( esc_html__( 'Use the timer editor to preview a design.', 'tickloom-countdown-timers' ), '', array( 'response' => 405 ) );
        }
        check_admin_referer( 'email_countdown_timer_admin' );
        $surface = Email_Countdown_Timer_Design_Preview::choice( 'tickloom_preview_surface', array( 'website', 'email' ) );
        $sample = Email_Countdown_Timer_Design_Preview::choice( 'tickloom_preview_sample', array( 'current', 'under-day', 'expired' ) );
        $data = array();
        foreach ( self::defaults() as $key => $default ) {
            $data[ $key ] = self::posted( $key, (string) $default );
        }
        unset( $data['coupon_id'] );
        $data['hide_days'] = '1' === self::posted( 'hide_days' );
        foreach ( array( 'bg', 'dc', 'lc' ) as $color ) {
            if ( ! str_starts_with( $data[ $color ], '#' ) ) {
                $data[ $color ] = '#' . $data[ $color ];
            }
        }
        $copy_input = array();
        $copy_errors = array();
        $copy = self::website_input( array(), $copy_input, $copy_errors );
        if ( $copy_errors ) {
            wp_die( esc_html( reset( $copy_errors ) ), '', array( 'response' => 422 ) );
        }
        $now = time();
        $website_markup = '';
        $frame = null;
        $handle = '';
        try {
            $config = Email_Countdown_Timer_Config::normalize( $data );
            $mode = $config['schedule_mode'] ?? 'fixed';
            $shipping = 'shipping' === $mode;
            $shipping_state = $shipping ? Email_Countdown_Timer_Config::shipping_state( $config, $now ) : array();
            $deadline = Email_Countdown_Timer_Config::deadline( $config, $now );
            // Only refresh an actual occurrence. The other timing choices are fixed examples.
            $renew = 'current' === $sample && in_array( $mode, array( 'repeat', 'dates' ), true )
                && Email_Countdown_Timer_Config::deadline( $config, $deadline ) > $deadline;
            $website_only = in_array( $mode, array( 'evergreen', 'shipping' ), true );
            $native_website = 'website' === $surface && $website_only;
            $unavailable_email = 'email' === $surface && $website_only;
            if ( 'current' !== $sample || $shipping ) {
                $deadline = match ( $sample ) {
                    'expired' => $now - 60,
                    'under-day' => $now + 3 * HOUR_IN_SECONDS + 135,
                    default => ! empty( $shipping_state['active'] ) ? $shipping_state['until'] : $now - 60,
                };
                if ( ! $native_website ) {
                    $config['schedule_mode'] = 'fixed';
                    $config['deadline'] = ( new DateTimeImmutable( '@' . $deadline ) )->setTimezone( new DateTimeZone( $config['tz'] ) )->format( 'Y-m-d\TH:i:s' );
                }
            }
            $ending = empty( $config['expiry_image_id'] ) ? null : Email_Countdown_Timer_End_Image::resolve( $config['expiry_image_id'] );
            unset( $config['expiry_image_id'] );
            $raster = new Email_Countdown_Timer_Renderer();
            if ( $native_website ) {
                require_once __DIR__ . '/class-email-countdown-timer-live.php';
                $preview = array( 'now' => $now, 'deadline' => $deadline );
                if ( ! $shipping && $ending && function_exists( 'imagecreatetruecolor' ) ) {
                    // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- An in-memory PNG for an editor-only preview.
                    $preview['end_image'] = 'data:image/png;base64,' . base64_encode( $raster->render_static( $config, $deadline, $deadline, 'png', $ending ) );
                }
                $website_markup = Email_Countdown_Timer_Live::render( 'design-preview', $config, $preview );
                $handle = 'email-countdown-timer-live';
            } elseif ( $unavailable_email ) {
                $website_markup = '<p>' . esc_html__( 'This timing mode is available for website countdowns.', 'tickloom-countdown-timers' ) . '</p>';
            } elseif ( ! function_exists( 'imagecreatetruecolor' ) ) {
                wp_die( esc_html__( 'The image preview requires PHP GD.', 'tickloom-countdown-timers' ), '', array( 'response' => 422 ) );
            } elseif ( $deadline > $now ) {
                $frame = Email_Countdown_Timer_Frame::payload( 'design-preview', $config, $now );
                $frame['updateWithReducedMotion'] = true;
                $frame['serverNow'] = $now;
                if ( 'sent' === ( $config['schedule_mode'] ?? '' ) ) {
                    $frame['notBefore'] = $deadline - $config['duration_minutes'] * MINUTE_IN_SECONDS;
                }
                $image = $frame['fallback'];
                unset( $frame['fallback'] );
                if ( $ending ) {
                    // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- An in-memory PNG for an editor-only preview.
                    $frame['end'] = 'data:image/png;base64,' . base64_encode( $raster->render_static( $config, $deadline, $deadline, 'png', $ending ) );
                }
                $handle = 'email-countdown-timer-design-clock';
                wp_enqueue_script( $handle, plugins_url( 'assets/frame.js', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION, true );
            } else {
                $snapshot = Email_Countdown_Timer_Config::snapshot_time( $config, $deadline, $now );
                // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- An in-memory PNG for an editor-only preview.
                $image = 'data:image/png;base64,' . base64_encode( $raster->render_static( $config, $deadline, $snapshot, 'png', $ending ) );
            }
        } catch ( InvalidArgumentException | RuntimeException $error ) {
            wp_die( esc_html__( 'Check the timer settings and the server rendering requirements.', 'tickloom-countdown-timers' ), '', array( 'response' => 422 ) );
        }
        Email_Countdown_Timer_Design_Preview::headers();
        Email_Countdown_Timer_Design_Preview::assets();
        $alt = Email_Countdown_Timer_Config::alt( $config, __( 'Countdown', 'tickloom-countdown-timers' ) );
        ?>
        <!doctype html><html <?php language_attributes(); ?>>
        <head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php esc_html_e( 'Countdown design preview', 'tickloom-countdown-timers' ); ?></title>
            <?php Email_Countdown_Timer_Design_Preview::print_styles( $native_website ? array( 'email-countdown-timer-live' ) : array() ); ?>
        </head><body class="tickloom-preview-document" data-tickloom-preview-document>
        <header class="tickloom-preview-document-header"><?php echo 'email' === $surface ? esc_html__( 'Email image · live simulation', 'tickloom-countdown-timers' ) : esc_html__( 'Website countdown', 'tickloom-countdown-timers' ); ?></header>
        <main class="tickloom-preview-document-main"<?php if ( $renew ) : ?> data-renew-seconds="<?php echo esc_attr( (string) ( $deadline - $now ) ); ?>"<?php endif; ?>>
        <?php
        if ( 'website' === $surface && ! empty( $copy['website_hide_expired'] ) && ! $renew && ! in_array( $mode, array( 'repeat', 'shipping' ), true ) ) {
            $copy['preview_end'] = $deadline;
        }
        if ( ! $native_website && ! $unavailable_email ) :
            ob_start();
        ?>
            <img id="ect-frame-fallback" src="<?php echo esc_attr( $image ); ?>" alt="<?php echo esc_attr( $alt ); ?>">
            <?php if ( $frame ) : ?>
                <canvas id="ect-frame-canvas" width="<?php echo esc_attr( (string) $frame['w'] ); ?>" height="<?php echo esc_attr( (string) $frame['h'] ); ?>" role="img" aria-label="<?php echo esc_attr( $alt ); ?>" hidden></canvas>
                <script type="application/json" id="ect-frame-data"><?php echo wp_json_encode( $frame, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Inert, hex-escaped JSON. ?></script>
            <?php endif; ?>
        <?php
            $website_markup = (string) ob_get_clean();
        endif;
        echo 'website' === $surface ? Email_Countdown_Timer_Website::wrap( $website_markup, $copy ) : $website_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The timer markup is escaped above and website copy is allowlisted.
        ?>
        <p data-ecd-expired-note hidden><?php esc_html_e( 'The timer and both texts are hidden after the deadline.', 'tickloom-countdown-timers' ); ?></p>
        </main><?php Email_Countdown_Timer_Design_Preview::print_scripts( $handle ? array( $handle ) : array() ); ?></body></html>
        <?php
        exit;
    }

    public static function handle_post(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage timers.', 'tickloom-countdown-timers' ), '', array( 'response' => 403 ) );
            return;
        }
        if ( 'POST' !== Email_Countdown_Timer_Config::request_method() ) {
            wp_die( esc_html__( 'Use the timer form to make this change.', 'tickloom-countdown-timers' ), '', array( 'response' => 405 ) );
            return;
        }
        check_admin_referer( 'email_countdown_timer_admin' );
        self::$pending = null;
        $timers = get_option( self::OPTION, array() );
        if ( ! is_array( $timers ) ) {
            wp_die( esc_html__( 'Stored timer data is invalid. Restore a backup before making changes.', 'tickloom-countdown-timers' ), '', array( 'response' => 500 ) );
            return;
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- request_id applies the WordPress slug sanitizer without losing percent-encoded legacy IDs.
        $original = Email_Countdown_Timer_Config::request_id( $_POST['original_id'] ?? null );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Same normalization as the original timer ID.
        $id = Email_Countdown_Timer_Config::request_id( $_POST['timer_id'] ?? null );
        $action = self::posted( 'ecd_action' );
        $name_workflow = '1' === self::posted( 'name_workflow' );
        if ( $name_workflow && 'email_countdown_timer_save' === $action ) {
            $id = '' === $original ? self::suggested_id() : $original;
        }
        $errors = array();
        $data = array();
        $defaults = self::defaults( '' === $original );
        $quick_create = 'email_countdown_timer_save' === $action && 'quick' === self::posted( 'creation_mode' );
        $custom_look = array();
        if ( $quick_create ) {
            $presets = self::presets();
            $preset = self::posted( 'appearance_preset' );
            $custom = Email_Countdown_Timer_Presets::all()[ $preset ] ?? null;
            if ( '' !== $original || ( ! isset( $presets[ $preset ] ) && null === $custom ) ) {
                $errors['form'] = __( 'Quick Create needs a new timer and one of the listed appearance presets. Review the fields below before saving.', 'tickloom-countdown-timers' );
            } elseif ( null !== $custom ) {
                $custom_look = $custom['settings'];
                if ( '' !== $custom_look['font'] && ! in_array( $custom_look['font'], Email_Countdown_Timer_Config::fonts(), true ) ) {
                    $custom_look['font'] = '';
                }
            } else {
                foreach ( array( 'bg', 'dc', 'lc' ) as $color ) {
                    $defaults[ $color ] = $presets[ $preset ][ $color ];
                }
                $defaults['font'] = self::preset_font( $presets[ $preset ] );
                $label_presets = self::label_presets();
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Capability, POST and nonce checked above; only code-owned presets may supply labels.
                $language = array_key_exists( 'label_preset', $_POST ) ? self::posted( 'label_preset' ) : 'en';
                if ( ! isset( $label_presets[ $language ] ) ) {
                    $errors['form'] = __( 'Choose one of the listed countdown label languages.', 'tickloom-countdown-timers' );
                } else {
                    $defaults = array_replace( $defaults, $label_presets[ $language ]['labels'] );
                }
            }
        }
        // Missing fields in old edit forms keep that campaign's interpretation.
        if ( '' !== $original ) {
            $defaults['tz'] = Email_Countdown_Timer_Config::text( $timers[ $original ] ?? array(), 'tz', 'Europe/Warsaw' );
            foreach ( Email_Countdown_Timer_Config::TIMING_DEFAULTS as $field => $default ) {
                $defaults[ $field ] = $timers[ $original ][ $field ] ?? $default;
            }
            $defaults['coupon_id'] = $timers[ $original ]['coupon_id'] ?? 0;
        }
        foreach ( $defaults as $key => $default ) {
            if ( array_key_exists( $key, $custom_look ) ) {
                $data[ $key ] = (string) $custom_look[ $key ];
                continue;
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above; reject malformed typed input before normalization.
            if ( isset( $_POST[ $key ] ) && ! is_string( $_POST[ $key ] ) ) {
                $errors[ $key ] = __( 'Enter a single value for this field.', 'tickloom-countdown-timers' );
            }
            $data[ $key ] = self::posted( $key, 'deadline' === $key ? '' : (string) $default );
        }
        $data['hide_days'] = $custom_look['hide_days'] ?? ( '1' === self::posted( 'hide_days' ) ? 1 : 0 );
        if ( '' === $original && '' === trim( $data['tz'] ) ) {
            $data['tz'] = $defaults['tz'];
        }
        // Preserve old forms and existing metadata when the field is absent.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
        if ( ! $quick_create && ! array_key_exists( 'alt', $_POST ) ) {
            unset( $data['alt'] );
            if ( isset( $timers[ $original ]['alt'] ) ) {
                $data['alt'] = $timers[ $original ]['alt'];
            }
        }

        // A pre-update edit form must not erase the new optional selection.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Capability, POST and nonce were checked above.
        if ( ! array_key_exists( 'expiry_image_id', $_POST ) ) {
            unset( $data['expiry_image_id'] );
            if ( isset( $timers[ $original ]['expiry_image_id'] ) ) {
                $data['expiry_image_id'] = $timers[ $original ]['expiry_image_id'];
            }
        }

        $metadata_only = in_array( $action, array( 'email_countdown_timer_archive', 'email_countdown_timer_restore' ), true );
        if ( $metadata_only ) {
            if ( '' === $id || ! isset( $timers[ $id ] ) || ! is_array( $timers[ $id ] ) ) {
                wp_die( esc_html__( 'Choose an existing timer to archive or restore.', 'tickloom-countdown-timers' ), '', array( 'response' => 400 ) );
                return;
            }
            if ( 'email_countdown_timer_archive' === $action ) {
                $timers[ $id ]['archived'] = true;
            } else {
                unset( $timers[ $id ]['archived'] );
            }
        } elseif ( 'email_countdown_timer_delete' === $action ) {
            $confirmed = isset( $_POST['confirm_delete'] ) && '1' === $_POST['confirm_delete'];
            if ( '' === $id || ! isset( $timers[ $id ] ) || ! $confirmed ) {
                wp_die( esc_html__( 'Confirm deletion of an existing timer.', 'tickloom-countdown-timers' ), '', array( 'response' => 400 ) );
                return;
            }
            unset( $timers[ $id ] );
        } elseif ( 'email_countdown_timer_save' === $action ) {
            $website = self::website_input( $timers[ $original ] ?? array(), $data, $errors );
            // Missing fields in older forms preserve optional administration metadata.
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- POST/capability/nonce checked above; bounded, sanitized and escaped in admin views only.
            if ( array_key_exists( 'campaign_name', $_POST ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above; reject non-string names before reading the value.
                if ( ! is_string( $_POST['campaign_name'] ) || strlen( self::posted( 'campaign_name' ) ) > 200 ) {
                    $errors['campaign_name'] = __( 'Use plain text for the timer name, up to 200 bytes.', 'tickloom-countdown-timers' );
                }
                $data['campaign_name'] = sanitize_text_field( self::posted( 'campaign_name' ) );
            } else {
                $data['campaign_name'] = self::campaign_name( $timers[ $original ] ?? array() );
            }
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Entry gate verified POST, capability and nonce; validate older forms that submit a name too.
            if ( $name_workflow || array_key_exists( 'campaign_name', $_POST ) ) {
                if ( '' === trim( $data['campaign_name'] ) ) {
                    $errors['campaign_name'] = __( 'Enter a unique timer name.', 'tickloom-countdown-timers' );
                } else {
                    $key = self::name_key( $data['campaign_name'] );
                    foreach ( $timers as $existing_id => $existing ) {
                        if ( (string) $existing_id !== $original && is_array( $existing ) && $key === self::name_key( self::campaign_name( $existing ) ) ) {
                            $errors['campaign_name'] = __( 'This timer name is already used. Choose a different name.', 'tickloom-countdown-timers' );
                            break;
                        }
                    }
                }
            }
            if ( '' === $id ) {
                $errors['timer_id'] = __( 'Enter a valid timer ID (maximum 200 bytes).', 'tickloom-countdown-timers' );
            } elseif ( '' === $original && array_key_exists( $id, $timers ) ) {
                $errors['timer_id'] = __( 'This ID already exists. Edit the existing timer or choose a different ID.', 'tickloom-countdown-timers' );
            } elseif ( '' !== $original && ( $original !== $id || ! isset( $timers[ $original ] ) ) ) {
                $errors['timer_id'] = __( 'The original timer no longer exists or its ID was changed. Return to Timers.', 'tickloom-countdown-timers' );
            }
            foreach ( array( 'size_digit' => array( 1, 200 ), 'size_label' => array( 1, 100 ), 'fixed_width' => array( 0, 4000 ) ) as $key => $range ) {
                $number = filter_var( $data[ $key ], FILTER_VALIDATE_INT );
                if ( false === $number || $number < $range[0] || $number > $range[1] ) {
                    /* translators: 1: minimum value, 2: maximum value. */
                    $errors[ $key ] = sprintf( __( 'Enter a whole number from %1$d to %2$d.', 'tickloom-countdown-timers' ), $range[0], $range[1] );
                }
            }
            foreach ( array( 'bg', 'dc', 'lc' ) as $key ) {
                $hex = $data[ $key ];
                $color = sanitize_hex_color( str_starts_with( $hex, '#' ) ? $hex : '#' . $hex );
                if ( ! $color ) {
                    $errors[ $key ] = __( 'Enter a HEX color, for example #135E96.', 'tickloom-countdown-timers' );
                } else {
                    $data[ $key ] = $color;
                }
            }
            foreach ( array( 'label_d', 'label_h', 'label_m', 'label_s' ) as $key ) {
                if ( strlen( $data[ $key ] ) > 256 ) {
                    $errors[ $key ] = __( 'Use at most 256 bytes for this label.', 'tickloom-countdown-timers' );
                }
            }
            if ( isset( $data['alt'] ) && strlen( $data['alt'] ) > 1000 ) {
                $errors['alt'] = __( 'Use at most 1000 bytes for alternative text.', 'tickloom-countdown-timers' );
            }
            try {
                new DateTimeZone( '' === $data['tz'] ? 'Europe/Warsaw' : $data['tz'] );
            } catch ( Exception $exception ) {
                $errors['tz'] = __( 'Enter a valid time zone, for example Europe/Warsaw.', 'tickloom-countdown-timers' );
            }
            if ( ! isset( $errors['tz'] ) ) {
                $timing_field = array( 'repeat' => 'repeat_every_days', 'dates' => 'deadline_list', 'sent' => 'duration_minutes', 'evergreen' => 'duration_minutes', 'shipping' => 'shipping_cutoff' );
                $invalid_timing_field = $timing_field[ $data['schedule_mode'] ] ?? 'schedule_mode';
                try {
                    Email_Countdown_Timer_Config::timing( $data );
                    $invalid_timing_field = 'shipping' === $data['schedule_mode'] ? 'shipping_cutoff' : 'deadline';
                    Email_Countdown_Timer_Config::deadline( $data );
                } catch ( InvalidArgumentException $exception ) {
                    $errors[ $invalid_timing_field ] = $exception->getMessage();
                }
            }
            if ( array_key_exists( 'expiry_image_id', $data ) ) {
                try {
                    $end_id = Email_Countdown_Timer_End_Image::id( $data['expiry_image_id'] );
                    if ( ! Email_Countdown_Timer_End_Image::validate_selection( $end_id ) ) {
                        $errors['expiry_image_id'] = __( 'Choose an accessible local JPEG, PNG, GIF or WebP from the Media Library (up to 4 MiB and 4 million pixels), or use 0 for no end image.', 'tickloom-countdown-timers' );
                    }
                } catch ( InvalidArgumentException $exception ) {
                    $errors['expiry_image_id'] = __( 'Use a whole attachment ID, or 0 for no end image.', 'tickloom-countdown-timers' );
                }
            }
            $coupon = (int) ( $data['coupon_id'] ?? 0 );
            $old_coupon = (int) ( $timers[ $original ]['coupon_id'] ?? 0 );
            if ( $coupon > 0 && ! in_array( $data['schedule_mode'], array( 'fixed', 'sent' ), true ) ) {
                $errors['coupon_id'] = __( 'A WooCommerce coupon requires a fixed deadline or a planned send time.', 'tickloom-countdown-timers' );
            }
            // Removing a timer's rule never changes the WooCommerce coupon itself.
            // Only a WooCommerce manager may attach it or change its linked timing.
            $changed_timing = false;
            foreach ( array( 'deadline', 'tz', 'schedule_mode', 'duration_minutes' ) as $key ) {
                if ( ! $old_coupon ) break;
                $submitted = (string) ( $data[ $key ] ?? '' );
                $saved = (string) ( $timers[ $original ][ $key ] ?? ( 'tz' === $key ? 'Europe/Warsaw' : ( Email_Countdown_Timer_Config::TIMING_DEFAULTS[ $key ] ?? '' ) ) );
                if ( 'deadline' === $key ) {
                    // datetime-local may omit zero seconds without changing the actual deadline.
                    $submitted = preg_replace( '/^(\d{4}-\d{2}-\d{2}T\d{2}:\d{2}):00$/D', '$1', $submitted );
                    $saved = preg_replace( '/^(\d{4}-\d{2}-\d{2}T\d{2}:\d{2}):00$/D', '$1', $saved );
                }
                if ( $submitted !== $saved ) {
                    $changed_timing = true;
                }
            }
            $changed_coupon = $coupon !== $old_coupon;
            $coupon_permission_required = $changed_coupon || $changed_timing;
            $coupon_type_required = $changed_coupon || ( $changed_timing && class_exists( 'WooCommerce' ) );
            if ( $coupon > 0 && ( ( $coupon_permission_required && ! current_user_can( 'manage_woocommerce' ) )
                || ( $coupon_type_required && 'shop_coupon' !== get_post_type( $coupon ) ) ) ) {
                $errors['coupon_id'] = __( 'Choose an existing WooCommerce coupon you can manage.', 'tickloom-countdown-timers' );
            }
            try {
                $normalized = Email_Countdown_Timer_Config::normalize( $data );
            } catch ( InvalidArgumentException $exception ) {
                if ( empty( $errors ) ) {
                    $errors['font'] = $exception->getMessage();
                }
            }
            if ( empty( $errors ) ) {
                $errors = self::preflight( $normalized );
            }
            if ( ! empty( $errors ) ) {
                self::$pending = array( 'id' => self::posted( 'timer_id' ), 'original' => $original, 'data' => $data, 'errors' => $errors );
                return;
            }
            // The renderer normalizer deliberately excludes this private metadata.
            if ( '' !== $data['campaign_name'] ) {
                $normalized['campaign_name'] = $data['campaign_name'];
            }
            if ( '' !== $original && self::archived( $timers[ $original ] ?? array() ) ) {
                $normalized['archived'] = true;
            }
            $timers[ $id ] = $normalized + $website;
        } else {
            return;
        }
        if ( ! update_option( self::OPTION, $timers, false ) && get_option( self::OPTION, array() ) !== $timers ) {
            wp_die( esc_html__( 'The database could not save this change. No success has been recorded.', 'tickloom-countdown-timers' ), '', array( 'response' => 500 ) );
            return;
        }
        if ( ! $metadata_only ) {
            foreach ( array( 'png', 'gif', 'webp' ) as $format ) {
                delete_transient( 'ecd_v1211_' . hash( 'sha256', $id . '|' . $format ) );
            }
        }
        if ( $metadata_only ) {
            $args = array( 'filter' => 'email_countdown_timer_archive' === $action ? 'active' : 'archived',
                'status' => 'email_countdown_timer_archive' === $action ? 'archived' : 'restored' );
        } else {
            $args = 'email_countdown_timer_delete' === $action
                ? array( 'status' => 'deleted' ) : array( 'edit' => $id, 'status' => 'saved' );
        }
        wp_safe_redirect( self::url( $args ) );
        exit;
    }

    /** Read website fields after the save or design preview has verified capability and nonce. */
    private static function website_input( array $previous, array &$data, array &$errors ): array {
        $website = array();
        $default = (string) ( $previous['website_hide_expired'] ?? 0 );
        $data['website_hide_expired'] = '1' === self::posted( 'website_hide_expired', $default ) ? 1 : 0;
        if ( $data['website_hide_expired'] ) {
            $website['website_hide_expired'] = 1;
        }
        foreach ( array( 'website_prefix', 'website_suffix', 'website_include', 'website_exclude' ) as $field ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The caller verified the nonce. Older and quick-create forms omit these fields.
            if ( ! array_key_exists( $field, $_POST ) ) {
                if ( array_key_exists( $field, $previous ) ) {
                    $website[ $field ] = $previous[ $field ];
                    $data[ $field ] = $previous[ $field ];
                }
                continue;
            }
            $is_rule = in_array( $field, array( 'website_include', 'website_exclude' ), true );
            $limit = $is_rule ? Email_Countdown_Timer_Website::RULE_LIMIT : Email_Countdown_Timer_Website::TEXT_LIMIT;
            // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- After nonce verification, check the raw type and size, unslash once, then validate the bounded value as HTML or page rules below.
            $raw = is_string( $_POST[ $field ] ) && strlen( $_POST[ $field ] ) <= 2 * $limit ? wp_unslash( $_POST[ $field ] ) : null;
            if ( null === $raw || strlen( $raw ) > $limit ) {
                $errors[ $field ] = sprintf( /* translators: %s: maximum field size in bytes. */ __( 'Enter a single value of up to %s bytes.', 'tickloom-countdown-timers' ), number_format_i18n( $limit ) );
                continue;
            }
            $data[ $field ] = $is_rule ? $raw : Email_Countdown_Timer_Website::text_html( $raw );
            $value = $is_rule ? Email_Countdown_Timer_Website::parse_rules( $raw ) : $data[ $field ];
            if ( null === $value ) {
                $errors[ $field ] = __( 'Use one same-site URL, post or page ID, exact path, prefix path, or valid regex followed by a pattern per line. Use up to 8 regex rules per list.', 'tickloom-countdown-timers' );
            } elseif ( $value ) {
                $website[ $field ] = $value;
            }
        }
        return $website;
    }

    public static function website_fields( array $ui ): void {
        foreach ( array( 'website_prefix' => __( 'Text before the timer (prefix)', 'tickloom-countdown-timers' ), 'website_suffix' => __( 'Text after the timer (suffix)', 'tickloom-countdown-timers' ) ) as $field => $label ) {
            $id = 'ect-' . $field;
            $value = Email_Countdown_Timer_Website::text_html( self::value( $ui, $field ) );
            ?>
            <div class="ect-field">
                <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
                <?php if ( function_exists( 'wp_editor' ) ) {
                    $image = current_user_can( 'upload_files' ) ? ',ect_website_image' : '';
                    wp_editor( $value, $id, array(
                        'textarea_name' => $field, 'textarea_rows' => 7, 'media_buttons' => false,
                        'tinymce' => array(
                            'wp_skip_init' => true,
                            'toolbar1' => 'formatselect,bold,italic,bullist,numlist,link,unlink' . $image . ',undo,redo',
                            'toolbar2' => '', 'block_formats' => 'Paragraph=p;Heading 2=h2;Heading 3=h3;Heading 4=h4;Quote=blockquote',
                            'valid_elements' => '@[style],p,div,span,br,strong,b,em,i,u,s,small,sub,sup,h2,h3,h4,blockquote,ul,ol,li,a[href|title],img[class|src|alt|width|height]',
                        ),
                        'quicktags' => array( 'buttons' => 'strong,em,link,ul,ol,li,block,close' . $image ),
                    ) );
                } else { ?>
                    <textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $field ); ?>" rows="3"><?php echo esc_textarea( $value ); ?></textarea>
                <?php } ?>
                <p class="ect-error"><?php echo esc_html( $ui['errors'][ $field ] ?? '' ); ?></p>
            </div>
            <?php
        }
    }

    public static function website_rules( array $ui ): void {
        foreach ( array( 'website_include' => __( 'Include rules', 'tickloom-countdown-timers' ), 'website_exclude' => __( 'Exclude rules', 'tickloom-countdown-timers' ) ) as $field => $label ) {
            $value = $ui['data'][ $field ] ?? '';
            ?>
            <div class="ect-field">
                <label for="ect-<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $label ); ?></label>
                <textarea class="large-text code" id="ect-<?php echo esc_attr( $field ); ?>" name="<?php echo esc_attr( $field ); ?>" rows="3" dir="ltr" aria-describedby="ect-website-rules-help" maxlength="<?php echo esc_attr( (string) Email_Countdown_Timer_Website::RULE_LIMIT ); ?>"><?php echo esc_textarea( is_array( $value ) ? Email_Countdown_Timer_Website::rules_text( $value ) : $value ); ?></textarea>
                <p class="ect-error"><?php echo esc_html( $ui['errors'][ $field ] ?? '' ); ?></p>
            </div>
            <?php
        }
    }

    /** Only save-time checks: do not retroactively invalidate existing public images. */
    public static function preflight( array $config ): array {
        if ( 'shipping' === ( $config['schedule_mode'] ?? '' ) ) return array();
        // Missing GD is surfaced in the panel. Settings remain editable on a temporarily
        // unavailable backend; never claim that geometry was verified in that case.
        if ( ! function_exists( 'imagecreatetruecolor' ) ) {
            return array();
        }
        $font = Email_Countdown_Timer_Config::fontPath( $config['font'] );
        $ttf = null !== $font && function_exists( 'imagettfbbox' ) && function_exists( 'imagettftext' );
        $errors = array();
        if ( ! $ttf ) {
            foreach ( array( 'label_d', 'label_h', 'label_m', 'label_s' ) as $field ) {
                if ( preg_match( '/[^\x20-\x7e]/', $config[ $field ] ) ) {
                    $errors[ $field ] = __( 'The active bitmap fallback supports printable ASCII labels only. Select an available TTF/OTF with the required characters.', 'tickloom-countdown-timers' );
                }
            }
        }
        try {
            $now = time();
            $deadline = Email_Countdown_Timer_Config::deadline( $config, $now );
            ( new Email_Countdown_Timer_Renderer() )->measure( $config, $deadline, Email_Countdown_Timer_Config::snapshot_time( $config, $deadline, $now ) );
        } catch ( Throwable $error ) {
            $errors['font'] = __( 'This font, text and size combination cannot be rendered. Check the font and reduce text size or width. Maximum: 4000 by 1000 pixels and 400000 pixels total.', 'tickloom-countdown-timers' );
        }
        return $errors;
    }

    public static function render(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $email_countdown_timer_ui = self::state();
        require __DIR__ . '/admin-view.php';
    }

    public static function query(): array {
        $query = array();
        foreach ( array( 'edit', 'duplicate' ) as $key ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput -- Read-only navigation; request_id unslashes and normalizes the slug before lookup.
            $id = Email_Countdown_Timer_Config::request_id( $_GET[ $key ] ?? null );
            if ( '' !== $id ) $query[ $key ] = $id;
        }
        foreach ( array( 'view', 'filter', 's', 'paged', 'status' ) as $key ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation, restricted to these keys.
            if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ) $query[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
        }
        return $query;
    }

    public static function state(): array {
        $query = self::query();
        $timers = self::timers();
        $edit = $query['edit'] ?? '';
        $pending = self::$pending;
        $duplicate = '' === $edit && ! $pending ? ( $query['duplicate'] ?? '' ) : '';
        $source = '' !== $duplicate ? ( $timers[ $duplicate ] ?? null ) : null;
        $view = $pending || '' !== $edit || '' !== $duplicate || 'new' === Email_Countdown_Timer_Config::text( $query, 'view' ) ? 'editor' : 'list';
        $original = $pending ? $pending['original'] : $edit;
        $saved = '' !== $original && isset( $timers[ $original ] ) ? $timers[ $original ] : null;
        $data = array_replace( self::defaults( null === $saved && null === $source ), $saved ?? $source ?? array() );
        $data['website_hide_expired'] ??= $saved || $source ? 0 : 1;
        $data['campaign_name'] = self::campaign_name( $saved ?? $source ?? array() );
        $errors = $pending['errors'] ?? array();
        if ( '' !== $original && null === $saved ) {
            $errors['timer_id'] = __( 'This timer no longer exists. Return to Timers to create a new one.', 'tickloom-countdown-timers' );
        }
        if ( '' !== $duplicate && null === $source ) {
            $errors['form'] = __( 'The source timer no longer exists. Return to Timers and choose another campaign.', 'tickloom-countdown-timers' );
        }
        if ( $saved || $source ) {
            try {
                Email_Countdown_Timer_Config::normalize( $saved ?? $source );
            } catch ( InvalidArgumentException $exception ) {
                $errors['form'] = __( 'The saved configuration contains invalid values. Review the fields before saving.', 'tickloom-countdown-timers' );
            }
        }
        if ( $pending ) {
            $data = $pending['data'];
        }
        $search = $query['s'] ?? '';
        $filter = 'archived' === Email_Countdown_Timer_Config::text( $query, 'filter' ) ? 'archived' : 'active';
        $archived_count = count( array_filter( $timers, array( self::class, 'archived' ) ) );
        $visible = array_filter( $timers, static fn( $timer ) => self::archived( $timer ) === ( 'archived' === $filter ) );
        $filtered = '' === $search ? $visible : array_filter( $visible, static fn( $timer, $id ) => false !== stripos( (string) $id, $search ) || false !== stripos( self::campaign_name( $timer ), $search ), ARRAY_FILTER_USE_BOTH );
        $pages = max( 1, (int) ceil( count( $filtered ) / 25 ) );
        $page = min( $pages, max( 1, (int) Email_Countdown_Timer_Config::text( $query, 'paged', '1' ) ) );
        $id = $pending ? $pending['id'] : ( '' === $edit && 'editor' === $view ? self::suggested_id() : $edit );
        return array( 'view' => $view, 'id' => $id, 'original' => $original, 'name_collisions' => self::name_collisions( $timers ),
            'data' => $data, 'errors' => $errors, 'saved' => $saved, 'search' => $search, 'page' => $page, 'pages' => $pages,
            'total' => count( $filtered ), 'timers' => array_slice( $filtered, ( $page - 1 ) * 25, 25, true ),
            'filter' => $filter, 'active_count' => count( $timers ) - $archived_count, 'archived_count' => $archived_count, 'duplicate_source' => $duplicate,
            'status' => Email_Countdown_Timer_Config::text( $query, 'status' ) );
    }

    public static function value( array $ui, string $key ): string {
        return Email_Countdown_Timer_Config::text( $ui['data'], $key );
    }

    public static function input( array $ui, string $key, string $label, string $type = 'text', string $help = '', array $attributes = array() ): void {
        $value = 'timer_id' === $key ? $ui['id'] : self::value( $ui, $key );
        // Native number inputs discard malformed text; retain it after a server error.
        if ( 'number' === $type && isset( $ui['errors'][ $key ] ) && false === filter_var( $value, FILTER_VALIDATE_INT ) ) {
            $type = 'text';
        }
        ?>
        <div class="ect-field">
            <label for="ect-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
            <input type="<?php echo esc_attr( $type ); ?>" id="ect-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>"
                aria-describedby="ect-help-<?php echo esc_attr( $key ); ?> ect-error-<?php echo esc_attr( $key ); ?>"
                <?php if ( isset( $ui['errors'][ $key ] ) ) : ?>aria-invalid="true"<?php endif; ?>
                <?php foreach ( $attributes as $attribute => $setting ) : ?>
                    <?php // Attributes are a fixed code-owned allowlist, never request keys. ?>
                    <?php if ( in_array( $attribute, array( 'min', 'max', 'step', 'maxlength', 'required', 'readonly', 'pattern' ), true ) ) : ?>
                        <?php echo esc_attr( $attribute ); ?>="<?php echo esc_attr( $setting ); ?>"
                    <?php endif; ?>
                <?php endforeach; ?>>
            <p class="description" id="ect-help-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $help ); ?></p>
            <p class="ect-error" id="ect-error-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $ui['errors'][ $key ] ?? '' ); ?></p>
        </div>
        <?php
    }

    /** PHP identifiers match the renderer; WordPress's manual-offset option values do not. */
    public static function timezone_input( string $id, string $value, string $error = '' ): void {
        $zones = DateTimeZone::listIdentifiers( DateTimeZone::ALL );
        $help_id = 'ect-tz' === $id ? 'ect-help-tz' : $id . '-help';
        $error_id = 'ect-tz' === $id ? 'ect-error-tz' : $id . '-error';
        // Keep exact saved aliases, fixed offsets and offending input selected.
        // Never silently substitute the first IANA zone on an edit or failed save.
        if ( ! in_array( $value, $zones, true ) ) {
            array_unshift( $zones, $value );
        }
        ?>
        <div class="ect-field">
            <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html__( 'Time Zone', 'tickloom-countdown-timers' ); ?></label>
            <select id="<?php echo esc_attr( $id ); ?>" name="tz" class="widefat" required aria-describedby="<?php echo esc_attr( $help_id . ' ' . $error_id ); ?>" <?php if ( '' !== $error ) : ?>aria-invalid="true"<?php endif; ?>>
                <?php foreach ( $zones as $zone ) : ?>
                    <option value="<?php echo esc_attr( $zone ); ?>" <?php selected( $value, $zone ); ?>><?php echo esc_html( '' === $zone ? __( 'Choose a time zone', 'tickloom-countdown-timers' ) : str_replace( '_', ' ', $zone ) ); ?></option>
                <?php endforeach; ?>
            </select>
            <p class="description" id="<?php echo esc_attr( $help_id ); ?>"><?php echo esc_html__( 'New timers use your browser time zone when available, otherwise the WordPress site time zone. Existing timers keep their saved zone. Named zones follow daylight saving changes; fixed offsets do not.', 'tickloom-countdown-timers' ); ?></p>
            <p class="ect-error" id="<?php echo esc_attr( $error_id ); ?>"><?php echo esc_html( $error ); ?></p>
        </div>
        <?php
    }

    public static function deadline_text( array $data ): string {
        try {
            if ( 'shipping' === ( $data['schedule_mode'] ?? '' ) ) return __( 'Shipping cutoff in the selected time zone', 'tickloom-countdown-timers' );
            if ( 'evergreen' === ( $data['schedule_mode'] ?? '' ) ) {
                /* translators: %d: duration in minutes. */
                return sprintf( __( '%d minutes per browser', 'tickloom-countdown-timers' ), (int) $data['duration_minutes'] );
            }
            $timestamp = Email_Countdown_Timer_Config::deadline( $data );
            $data['tz'] = Email_Countdown_Timer_Config::text( $data, 'tz', 'Europe/Warsaw' );
            $utc = new DateTimeImmutable( '@' . $timestamp );
            return $utc->setTimezone( new DateTimeZone( $data['tz'] ?: 'Europe/Warsaw' ) )->format( 'Y-m-d H:i:s P' )
                . ' (' . ( $data['tz'] ?: 'Europe/Warsaw' ) . ') / ' . $utc->format( 'Y-m-d H:i:s \U\T\C' );
        } catch ( Exception $exception ) {
            return __( 'Invalid deadline or time zone', 'tickloom-countdown-timers' );
        }
    }
}
