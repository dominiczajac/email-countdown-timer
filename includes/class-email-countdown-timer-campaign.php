<?php
/** A read-only deadline contract, plus administrator-requested companion drafts. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Email_Countdown_Timer_Campaign {
    private const ACTION = 'tickloom_create_campaign_drafts';
    private const NAME_LIMIT = 160;
    private const BARS = '\\Tickloom\\PromoBars\\Shared_Campaign';
    private const POPUPS = '\\Tickloom\\Popups\\Shared_Campaign';

    public static function register(): void {
        add_action( 'admin_post_' . self::ACTION, array( self::class, 'create' ) );
    }

    public static function deadline( string $id ): int {
        if ( '' === $id || Email_Countdown_Timer_Config::id( $id ) !== $id ) {
            return 0;
        }
        $timers = get_option( 'easy_countdown_timers', array() );
        $timer = is_array( $timers ) ? ( $timers[ $id ] ?? null ) : null;
        if ( ! is_array( $timer ) || ! empty( $timer['archived'] ) || 'fixed' !== ( $timer['schedule_mode'] ?? 'fixed' ) ) {
            return 0;
        }
        try {
            return max( 0, Email_Countdown_Timer_Config::deadline( $timer ) );
        } catch ( InvalidArgumentException $exception ) {
            return 0;
        }
    }

    private static function connected( string $companion ): bool {
        $methods = self::POPUPS === $companion
            ? array( 'can_create', 'draft', 'choices', 'uses_deadline', 'edit_url', 'discard_new_draft' )
            : array( 'can_create', 'draft', 'edit_url' );
        foreach ( $methods as $method ) {
            if ( ! is_callable( array( $companion, $method ) ) ) {
                return false;
            }
        }
        return $companion::can_create();
    }

    private static function unicode_names( bool $uses_popup ): bool {
        return defined( self::BARS . '::UNICODE_DRAFT_NAMES' )
            && ( ! $uses_popup || defined( self::POPUPS . '::UNICODE_DRAFT_NAMES' ) );
    }

    private static function fit_name( string $name, bool $unicode ): string {
        if ( $unicode ) {
            return preg_match( '/\A.{0,' . self::NAME_LIMIT . '}/us', $name, $match ) ? $match[0] : '';
        }
        $name = substr( $name, 0, self::NAME_LIMIT );
        // A byte boundary can fall inside the last UTF-8 character.
        while ( '' !== $name && ! preg_match( '//u', $name ) ) {
            $name = substr( $name, 0, -1 );
        }
        return $name;
    }

    public static function fields( string $id, array $saved ): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $bars = self::connected( self::BARS );
        $popups = self::connected( self::POPUPS );
        $deadline = self::deadline( $id );
        $unicode = self::unicode_names( $popups );
        ?>
        <section class="ect-card" id="ect-campaign-companions" aria-labelledby="ect-companions-title">
            <h3 id="ect-companions-title"><?php esc_html_e( 'Shared campaign deadline', 'tickloom-countdown-timers' ); ?></h3>
            <p><?php esc_html_e( 'Create a promo bar draft and optionally a linked popup. All linked offers use the timer’s saved fixed deadline. Edit and activate each draft in its own plugin.', 'tickloom-countdown-timers' ); ?></p>
            <?php self::result(); ?>
            <?php if ( ! $bars ) : ?>
                <p><?php esc_html_e( 'Activate or update Tickloom Notification & Promo Bars to create a draft here.', 'tickloom-countdown-timers' ); ?></p>
            <?php elseif ( $deadline <= time() ) : ?>
                <p><?php esc_html_e( 'Save an active fixed timer with a future deadline to create campaign drafts.', 'tickloom-countdown-timers' ); ?></p>
            <?php else : ?>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
                    <input type="hidden" name="timer_id" value="<?php echo esc_attr( $id ); ?>">
                    <?php wp_nonce_field( self::ACTION . '_' . $id ); ?>
                    <p><label for="ect-shared-name"><?php esc_html_e( 'Name for the new drafts', 'tickloom-countdown-timers' ); ?></label>
                        <input type="text" class="widefat" name="draft_name" id="ect-shared-name" aria-describedby="ect-shared-name-limit" maxlength="<?php echo esc_attr( (string) ( $unicode ? self::NAME_LIMIT * 2 : self::NAME_LIMIT ) ); ?>" value="<?php echo esc_attr( self::fit_name( Email_Countdown_Timer_Admin::display_name( $saved, $id ), self::unicode_names( false ) ) ); ?>">
                        <span class="description" id="ect-shared-name-limit"><?php
                            if ( $unicode ) {
                                esc_html_e( 'Use up to 160 characters.', 'tickloom-countdown-timers' );
                            } else {
                                esc_html_e( 'Older companion versions allow up to 160 bytes per name. Update both companion plugins to use longer names with accented characters.', 'tickloom-countdown-timers' );
                            }
                        ?></span></p>
                    <?php if ( $popups ) : ?>
                        <p><label for="ect-shared-popup"><?php esc_html_e( 'Linked popup', 'tickloom-countdown-timers' ); ?></label>
                            <select class="widefat" id="ect-shared-popup" name="linked_popup">
                                <option value="0"><?php esc_html_e( 'No popup', 'tickloom-countdown-timers' ); ?></option>
                                <option value="new"><?php esc_html_e( 'Create a linked popup draft', 'tickloom-countdown-timers' ); ?></option>
                                <?php foreach ( ( self::POPUPS )::choices( $id ) as $popup => $name ) : ?>
                                    <option value="<?php echo esc_attr( (string) $popup ); ?>"><?php echo esc_html( $name ); ?></option>
                                <?php endforeach; ?>
                            </select></p>
                    <?php else : ?>
                        <p class="description"><?php esc_html_e( 'Activate or update Tickloom Popups to add a linked popup draft.', 'tickloom-countdown-timers' ); ?></p>
                    <?php endif; ?>
                    <button class="button button-secondary" type="submit"><?php esc_html_e( 'Create campaign drafts', 'tickloom-countdown-timers' ); ?></button>
                </form>
            <?php endif; ?>
        </section>
        <?php
    }

    private static function result(): void {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only receipt links; each companion verifies management capability and the post type.
        $bar = isset( $_GET['tickloom_bar'] ) && is_string( $_GET['tickloom_bar'] ) ? absint( wp_unslash( $_GET['tickloom_bar'] ) ) : 0;
        $popup = isset( $_GET['tickloom_popup'] ) && is_string( $_GET['tickloom_popup'] ) ? absint( wp_unslash( $_GET['tickloom_popup'] ) ) : 0;
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $bar_url = $bar && self::connected( self::BARS ) ? ( self::BARS )::edit_url( $bar ) : '';
        $popup_url = $popup && self::connected( self::POPUPS ) ? ( self::POPUPS )::edit_url( $popup ) : '';
        if ( $bar_url || $popup_url ) {
            echo '<p role="status">' . esc_html__( 'Campaign drafts are ready to edit.', 'tickloom-countdown-timers' ) . '</p>';
        }
        if ( $bar_url ) {
            printf( '<p><a href="%s">%s</a></p>', esc_url( $bar_url ), esc_html__( 'Edit the bar draft', 'tickloom-countdown-timers' ) );
        }
        if ( $popup_url ) {
            printf( '<p><a href="%s">%s</a></p>', esc_url( $popup_url ), esc_html__( 'Edit the linked popup', 'tickloom-countdown-timers' ) );
        }
    }

    public static function create(): void {
        if ( ! current_user_can( 'manage_options' ) || ! self::connected( self::BARS ) || 'POST' !== Email_Countdown_Timer_Config::request_method() ) {
            wp_die( esc_html__( 'You cannot create campaign drafts here.', 'tickloom-countdown-timers' ), '', array( 'response' => 403 ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- The canonical ID selects the nonce action; access and verification precede all changes.
        $id = Email_Countdown_Timer_Config::request_id( $_POST['timer_id'] ?? null, true );
        check_admin_referer( self::ACTION . '_' . $id );
        $name = isset( $_POST['draft_name'] ) && is_string( $_POST['draft_name'] ) ? sanitize_text_field( wp_unslash( $_POST['draft_name'] ) ) : '';
        $choice = isset( $_POST['linked_popup'] ) && is_string( $_POST['linked_popup'] ) ? sanitize_text_field( wp_unslash( $_POST['linked_popup'] ) ) : '0';
        if ( self::deadline( $id ) <= time() || ! preg_match( '/^(?:0|new|[1-9][0-9]{0,15})$/D', $choice )
            || ( '0' !== $choice && ! self::connected( self::POPUPS ) ) ) {
            wp_die( esc_html__( 'The timer or popup is unavailable. Reload the timer and try again.', 'tickloom-countdown-timers' ), '', array( 'response' => 422, 'back_link' => true ) );
        }
        $unicode = self::unicode_names( 'new' === $choice );
        if ( self::fit_name( $name, $unicode ) !== $name ) {
            wp_die(
                $unicode
                    ? esc_html__( 'Use up to 160 characters for the draft name.', 'tickloom-countdown-timers' )
                    : esc_html__( 'Shorten the draft name or update your companion plugins to support longer names with accented characters.', 'tickloom-countdown-timers' ),
                '',
                array( 'response' => 422, 'back_link' => true )
            );
        }
        $name = '' !== $name ? $name : self::fit_name( __( 'Shared Tickloom campaign', 'tickloom-countdown-timers' ), $unicode );
        $popup = 0;
        $created_popup = false;
        try {
            if ( 'new' === $choice ) {
                $popup = ( self::POPUPS )::draft( $id, $name );
                if ( ! is_int( $popup ) || $popup < 1 ) {
                    throw new RuntimeException();
                }
                $created_popup = true;
            } elseif ( '0' !== $choice ) {
                $popup = (int) $choice;
                if ( ! ( self::POPUPS )::uses_deadline( $popup, $id ) ) {
                    throw new InvalidArgumentException();
                }
            }
            $bar = ( self::BARS )::draft( $id, $name, $popup );
            if ( ! is_int( $bar ) || $bar < 1 ) {
                throw new RuntimeException();
            }
        } catch ( Throwable $exception ) {
            if ( $created_popup ) {
                try {
                    ( self::POPUPS )::discard_new_draft( $popup, $id );
                } catch ( Throwable $cleanup_exception ) {
                    // Report any remaining popup without undoing edits made by a companion editor.
                }
                if ( false !== get_post_status( $popup ) ) {
                    wp_die( esc_html__( 'The promo bar could not be created and the linked popup remains. Check it in the Popups list before trying again.', 'tickloom-countdown-timers' ), '', array( 'response' => 422, 'back_link' => true ) );
                }
            }
            wp_die( esc_html__( 'The campaign drafts could not be created. Check that the selected timer and popup are still available, then try again.', 'tickloom-countdown-timers' ), '', array( 'response' => 422, 'back_link' => true ) );
        }
        require_once __DIR__ . '/class-email-countdown-timer-admin.php';
        wp_safe_redirect( Email_Countdown_Timer_Admin::url( array( 'edit' => $id, 'tickloom_bar' => $bar, 'tickloom_popup' => $popup ) ) . '#ect-campaign-companions' );
        exit;
    }
}
