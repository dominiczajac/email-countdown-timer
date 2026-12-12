<?php
/** Optional uninstall policy. No timer data is changed by saving this setting. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/class-email-countdown-timer-fonts.php';

final class Email_Countdown_Timer_Data_Settings {
    public const OPTION = 'email_countdown_timer_delete_data_on_uninstall';
    public const DATALAYER_OPTION = 'email_countdown_timer_datalayer';
    public const REVISION_OPTION = 'email_countdown_timer_data_settings_revision';

    public static function register(): void {
        add_action( 'admin_menu', array( self::class, 'add_menu' ) );
        add_action( 'admin_post_email_countdown_timer_save_data_settings', array( self::class, 'save' ) );
    }

    public static function add_menu(): void {
        require_once __DIR__ . '/class-email-countdown-timer-admin.php';
        $hook = add_submenu_page(
            Email_Countdown_Timer_Plugin::MENU_PAGE,
            __( 'Data Settings', 'tickloom-countdown-timers' ),
            __( 'Data Settings', 'tickloom-countdown-timers' ),
            'manage_options',
            'email-countdown-timer-data',
            array( self::class, 'render' )
        );
        Email_Countdown_Timer_Admin::add_screen( $hook );
    }

    public static function enabled(): bool {
        return in_array( get_option( self::OPTION, '0' ), array( '1', 1 ), true );
    }

    public static function save(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to change these settings.', 'tickloom-countdown-timers' ), '', array( 'response' => 403 ) );
            return;
        }
        if ( 'POST' !== Email_Countdown_Timer_Config::request_method() ) {
            wp_die( esc_html__( 'Use the settings form to make this change.', 'tickloom-countdown-timers' ), '', array( 'response' => 405 ) );
            return;
        }
        check_admin_referer( 'email_countdown_timer_data_settings' );
        $revision = max( 0, (int) get_option( self::REVISION_OPTION, 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Strict decimal and revision comparison below.
        $submitted = $_POST['settings_revision'] ?? null;
        if ( ! is_string( $submitted ) || ! ctype_digit( $submitted ) || (string) $revision !== $submitted ) {
            wp_die( esc_html__( 'The settings changed in another tab. Reload and try again.', 'tickloom-countdown-timers' ), '', array( 'response' => 409, 'back_link' => true ) );
            return;
        }
        // Validate both independent settings before writing either one. Missing means unchecked.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Strict string allowlist immediately below validates exact '0'/'1'; no escaped value can become consent.
        $raw = $_POST['delete_data_on_uninstall'] ?? '0';
        if ( ! is_string( $raw ) || ! in_array( $raw, array( '0', '1' ), true ) ) {
            wp_die( esc_html__( 'Invalid data retention setting.', 'tickloom-countdown-timers' ), '', array( 'response' => 400 ) );
            return;
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Strict exact-value allowlist below.
        $layer = $_POST['datalayer'] ?? '0';
        if ( ! is_string( $layer ) || ! in_array( $layer, array( '0', '1' ), true ) ) {
            wp_die( esc_html__( 'Invalid analytics setting.', 'tickloom-countdown-timers' ), '', array( 'response' => 400 ) );
            return;
        }
        update_option( self::OPTION, $raw, false );
        update_option( self::DATALAYER_OPTION, $layer, false );
        update_option( self::REVISION_OPTION, $revision + 1, false );
        wp_safe_redirect( add_query_arg( array( 'page' => 'email-countdown-timer-data', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public static function render(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        require_once __DIR__ . '/class-email-countdown-timer-status.php';
        ?>
        <div class="wrap email-countdown-admin ect-data">
            <h1><?php echo esc_html__( 'Tickloom Countdown Timers: Data Settings', 'tickloom-countdown-timers' ); ?></h1>
            <p><a href="<?php echo esc_url( Email_Countdown_Timer_Status::url( true ) ); ?>"><?php echo esc_html__( 'Troubleshooting', 'tickloom-countdown-timers' ); ?></a></p>
            <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice controlled by an exact constant; contains no query-supplied content.
            if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) : ?>
                <div class="notice notice-success"><p><?php echo esc_html__( 'Data settings saved. No timer data has been deleted.', 'tickloom-countdown-timers' ); ?></p></div>
            <?php endif; ?>
            <form class="ect-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="email_countdown_timer_save_data_settings">
                <input type="hidden" name="settings_revision" value="<?php echo esc_attr( (string) max( 0, (int) get_option( self::REVISION_OPTION, 0 ) ) ); ?>">
                <?php wp_nonce_field( 'email_countdown_timer_data_settings' ); ?>
                <fieldset>
                    <legend class="screen-reader-text"><?php echo esc_html__( 'Uninstall policy', 'tickloom-countdown-timers' ); ?></legend>
                    <label for="email-countdown-timer-delete-data">
                        <input id="email-countdown-timer-delete-data" type="checkbox" name="delete_data_on_uninstall" value="1" aria-describedby="email-countdown-timer-delete-help" <?php checked( self::enabled() ); ?>>
                        <?php echo esc_html__( 'Delete all plugin data when uninstalling', 'tickloom-countdown-timers' ); ?>
                    </label>
                    <p class="description" id="email-countdown-timer-delete-help"><?php echo esc_html__( 'Off by default. When enabled, deleting the plugin through WordPress permanently removes this site\'s timers, plugin options, and database image cache. Deactivation and saving this setting never delete timer data. Back up your configuration first.', 'tickloom-countdown-timers' ); ?></p>
                    <p><?php echo esc_html__( 'Existing emails and pages will no longer receive countdown images after the plugin is removed. Manually deleting files does not run this cleanup.', 'tickloom-countdown-timers' ); ?></p>
                    <?php if ( is_multisite() ) : ?>
                        <p><?php echo esc_html__( 'Multisite: this choice applies only to this site. Network uninstall removes data only on sites that have enabled this option.', 'tickloom-countdown-timers' ); ?></p>
                    <?php endif; ?>
                </fieldset>
                <fieldset>
                    <legend><?php esc_html_e( 'Analytics data layer', 'tickloom-countdown-timers' ); ?></legend>
                    <label><input type="checkbox" name="datalayer" value="1" <?php checked( '1', get_option( self::DATALAYER_OPTION, '0' ) ); ?>> <?php esc_html_e( 'Push website timer views, link clicks and completions to dataLayer', 'tickloom-countdown-timers' ); ?></label>
                    <p class="description"><?php esc_html_e( 'Off by default. In Google Tag Manager, create Custom Event triggers for tickloom_timer_view, tickloom_timer_click and tickloom_timer_complete. Map tickloom_id to a GA4 event parameter and require analytics consent before firing GA4. Clicks require a linked timer; completion is available for live website timers. Email GIFs cannot run JavaScript and do not push events. This plugin does not load Google Analytics.', 'tickloom-countdown-timers' ); ?></p>
                </fieldset>
                <?php submit_button( __( 'Save Data Settings', 'tickloom-countdown-timers' ) ); ?>
            </form>
            <section class="ect-card" aria-labelledby="email-countdown-render-title">
                <h2 id="email-countdown-render-title"><?php echo esc_html__( 'Rendering Diagnostics', 'tickloom-countdown-timers' ); ?></h2>
                <?php
                require_once __DIR__ . '/class-email-countdown-timer-render-lock.php';
                $email_countdown_timer_probe = Email_Countdown_Timer_Render_Lock::attempt( 'admin-capability-probe', 0 );
                if ( $email_countdown_timer_probe['lock'] ) {
                    $email_countdown_timer_probe['lock']->release();
                }
                ?>
                <p><?php
                    switch ( $email_countdown_timer_probe['state'] ) {
                        case 'acquired':
                            echo esc_html__( 'Database locking is available.', 'tickloom-countdown-timers' );
                            break;
                        case 'busy':
                            echo esc_html__( 'The diagnostic lock is currently busy. Refresh this screen to check again.', 'tickloom-countdown-timers' );
                            break;
                        case 'unsupported':
                            echo esc_html__( 'This database interface does not support the configured session-lock mechanism. Uncached images use static output.', 'tickloom-countdown-timers' );
                            break;
                        default:
                            echo esc_html__( 'The database lock check failed. Ask your host to check advisory-lock support and connectivity. Uncached images use static output.', 'tickloom-countdown-timers' );
                    }
                ?></p>
                <p><?php echo esc_html__( 'On a cache miss, image requests wait at most one second for a generation lock. If it is busy or unavailable, a current single-frame image is generated without replacing the animation cache. This avoids stale countdowns, but does not replace hosting rate limits. This probe is not a full database-proxy compatibility test.', 'tickloom-countdown-timers' ); ?></p>
            </section>
            <section class="ect-card" aria-labelledby="email-countdown-font-access-title">
                <h2 id="email-countdown-font-access-title"><?php echo esc_html__( 'Font File Access', 'tickloom-countdown-timers' ); ?></h2>
                <p><?php echo esc_html__( 'Local fonts may be publicly downloadable unless your host blocks HTTP access. This tool creates an Apache 2.4 deny rule and a blank index in this site\'s persistent font directory under uploads. Existing rules and symlinks are never replaced. For fonts still in the legacy plugin directory, use the copy tool and ask your host to protect any originals that remain.', 'tickloom-countdown-timers' ); ?></p>
                <p><?php echo esc_html__( 'Apache must allow the Require directive in .htaccess. nginx ignores .htaccess and needs a host-managed location rule. Writing these files does not verify protection: ask your host to check that direct GET and HEAD font requests are denied while timer images still work. No remote probe is performed.', 'tickloom-countdown-timers' ); ?></p>
                <p><?php echo esc_html__( 'Rules are retained on uninstall because manually managed fonts may remain. Blocking downloads does not grant a font license; verify permission for server-side rendering.', 'tickloom-countdown-timers' ); ?></p>
                <?php
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status label; no data or file mutation. Action is POST/capability/nonce protected.
                $email_countdown_timer_rules_status = isset( $_GET['font_rules'] ) && is_string( $_GET['font_rules'] ) ? sanitize_text_field( wp_unslash( $_GET['font_rules'] ) ) : '';
                if ( in_array( $email_countdown_timer_rules_status, array( 'written', 'incomplete' ), true ) ) : ?>
                    <p role="status"><?php echo esc_html__( 'Rule installation was attempted without overwriting existing files. Check directory permissions and existing rules with your host; HTTP protection is not verified.', 'tickloom-countdown-timers' ); ?></p>
                <?php endif; ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="email_countdown_timer_font_access">
                    <?php wp_nonce_field( 'email_countdown_timer_font_access' ); ?>
                    <?php submit_button( __( 'Install Font Access Rules (Apache)', 'tickloom-countdown-timers' ) ); ?>
                </form>
            </section>
            <section class="ect-card" aria-labelledby="email-countdown-fonts-title">
                <h2 id="email-countdown-fonts-title"><?php echo esc_html__( 'Local Fonts', 'tickloom-countdown-timers' ); ?></h2>
                <p><?php echo esc_html__( 'Use a persistent uploads directory for trusted static TTF/OTF files. No Google connection or browser upload is provided.', 'tickloom-countdown-timers' ); ?></p>
                <p><?php echo esc_html__( 'Persistent location: the uploads base directory, then tickloom-countdown-timers/fonts/. Multisite adds site-ID/ inside fonts/. The directory is created only when copying fonts, installing access rules, or manually through your hosting tools.', 'tickloom-countdown-timers' ); ?></p>
                <?php $email_countdown_timer_font_directory = Email_Countdown_Timer_Fonts::persistent_directory(); ?>
                <?php if ( $email_countdown_timer_font_directory ) : ?><p><code><?php echo esc_html( $email_countdown_timer_font_directory ); ?></code></p><?php endif; ?>
                <p><?php echo esc_html__( 'Copying preserves original files and timer names, never overwrites a different file, and processes at most 50 new files per request (5 MiB each). A same-name plugin-local file takes precedence while the old copy remains installed. Fonts in the previous uploads directory remain available. Copy font license notices manually.', 'tickloom-countdown-timers' ); ?></p>
                <p><?php echo esc_html__( 'Before the first upgrade from an older version, back up or copy plugin-local fonts manually: this version cannot recover files already deleted by an earlier updater. On multisite, prepare each site before a network update.', 'tickloom-countdown-timers' ); ?></p>
                <p><?php echo esc_html__( 'With uninstall cleanup enabled, only unchanged files created by this copy tool are removed. Manually uploaded or subsequently replaced files remain; shared directories are never recursively deleted.', 'tickloom-countdown-timers' ); ?></p>
                <?php
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only counts; numeric bounds and output escaping below. The copying action itself requires POST, capability and nonce.
                $email_countdown_timer_copied = isset( $_GET['fonts_copied'] ) && is_string( $_GET['fonts_copied'] ) ? filter_var( wp_unslash( $_GET['fonts_copied'] ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0, 'max_range' => 50 ) ) ) : false;
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Numeric read-only count; the copy action has its own authorization.
                $email_countdown_timer_skipped = isset( $_GET['fonts_skipped'] ) && is_string( $_GET['fonts_skipped'] ) ? filter_var( wp_unslash( $_GET['fonts_skipped'] ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0 ) ) ) : false;
                if ( false !== $email_countdown_timer_copied ) : ?>
                    <p role="status"><?php echo esc_html( sprintf( /* translators: 1: copied files, 2: skipped files. */ __( 'Copied: %1$d. Skipped or conflicting: %2$d. Original files are unchanged.', 'tickloom-countdown-timers' ), $email_countdown_timer_copied, $email_countdown_timer_skipped ?: 0 ) ); ?></p>
                <?php endif; ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="email_countdown_timer_copy_fonts">
                    <?php wp_nonce_field( 'email_countdown_timer_copy_fonts' ); ?>
                    <?php submit_button( __( 'Copy Legacy Fonts to Persistent Storage', 'tickloom-countdown-timers' ) ); ?>
                </form>
            </section>
        </div>
        <?php
    }
}
