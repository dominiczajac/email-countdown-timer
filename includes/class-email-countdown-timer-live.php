<?php
/** Opt-in website text output. Campaign storage and image rendering stay authoritative. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Email_Countdown_Timer_Live {
    public static function print_shipping( string $id, array $raw, ?array $preview = null ): void {
        try {
            $config = Email_Countdown_Timer_Config::normalize( $raw );
        } catch ( InvalidArgumentException $error ) {
            return;
        }
        wp_enqueue_script( 'email-countdown-timer-live', plugins_url( 'assets/live-countdown.js', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION, true );
        if ( ! is_admin() && '1' === get_option( Email_Countdown_Timer_Data_Settings::DATALAYER_OPTION, '0' ) ) {
            wp_enqueue_script( 'email-countdown-timer-datalayer', plugins_url( 'assets/timer-datalayer.js', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION, true );
        }
        $style_handle = 'email-countdown-timer-live';
        wp_enqueue_style( $style_handle, plugins_url( 'assets/live-countdown.css', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION );
        if ( is_admin() && null === $preview ) wp_print_styles( array( $style_handle ) );
        $url = add_query_arg( array( 'ecd_action' => 'render', 'ecd' => $id, 'mode' => 'static' ), home_url( '/' ) );
        $style = '--ecd-bg:' . $config['bg'] . ';--ecd-digit:' . $config['dc'] . ';--ecd-label:' . $config['lc'] . ';';
        $labels = Email_Countdown_Timer_Config::labels( $config );
        $preview_active = null !== $preview && $preview['deadline'] > $preview['now'];
        $cutoff = $preview_active ? ( new DateTimeImmutable( '@' . $preview['deadline'] ) )->setTimezone( new DateTimeZone( $config['tz'] ) ) : null;
        ?>
        <section class="ecd-live ecd-shipping" aria-label="<?php esc_attr_e( 'Shipping cutoff', 'tickloom-countdown-timers' ); ?>"
            <?php if ( null === $preview ) : ?>data-ecd-shipping="<?php echo esc_url( $url ); ?>"<?php else : ?>data-ecd-preview-cutoff="<?php echo esc_attr( (string) $preview['deadline'] ); ?>"<?php endif; ?>
            <?php if ( $preview_active ) : ?>data-shipping-active<?php endif; ?> style="<?php echo esc_attr( $style ); ?>"<?php if ( ! is_admin() && '1' === get_option( Email_Countdown_Timer_Data_Settings::DATALAYER_OPTION, '0' ) ) : ?> data-ecd-layer-id="<?php echo esc_attr( $id ); ?>"<?php endif; ?>>
            <div class="ecd-shipping__messages" aria-live="polite">
                <p data-shipping-pending<?php echo null !== $preview ? ' hidden' : ''; ?>><?php esc_html_e( 'Check the store’s dispatch schedule.', 'tickloom-countdown-timers' ); ?></p>
                <p data-shipping-open<?php echo $preview_active ? '' : ' hidden'; ?>><?php esc_html_e( 'Order before the cutoff for dispatch today.', 'tickloom-countdown-timers' ); ?></p>
                <p data-shipping-cutoff<?php echo $preview_active ? '' : ' hidden'; ?>><?php esc_html_e( 'Cutoff time:', 'tickloom-countdown-timers' ); ?> <time<?php if ( $cutoff ) : ?> datetime="<?php echo esc_attr( $cutoff->format( DATE_ATOM ) ); ?>"<?php endif; ?>><?php echo $cutoff ? esc_html( $cutoff->format( 'H:i (\U\T\CP)' ) ) : ''; ?></time></p>
                <p data-shipping-closed<?php echo null === $preview || $preview_active ? ' hidden' : ''; ?>><?php echo esc_html( $config['shipping_closed_text'] ?: __( 'Today’s dispatch window is closed.', 'tickloom-countdown-timers' ) ); ?></p>
            </div>
            <div class="ecd-live__digits ecd-live__digits--three" data-shipping-digits aria-hidden="true">
                <?php foreach ( array( 'h', 'm', 's' ) as $unit ) : ?>
                    <div class="ecd-live__unit"><span class="ecd-live__number" data-ecd-unit="<?php echo esc_attr( $unit ); ?>">00</span><span class="ecd-live__label"><?php echo esc_html( $labels[ $unit ] ); ?></span></div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }

    public static function render( string $id, array $raw, ?array $preview = null ): string {
        if ( 'shipping' === ( $raw['schedule_mode'] ?? '' ) ) {
            ob_start();
            self::print_shipping( $id, $raw, $preview );
            return (string) ob_get_clean();
        }
        try {
            $config = Email_Countdown_Timer_Config::normalize( $raw );
            $deadline = $preview['deadline'] ?? Email_Countdown_Timer_Config::deadline( $config );
            $date = ( new DateTimeImmutable( '@' . $deadline ) )->setTimezone( new DateTimeZone( $config['tz'] ) );
        } catch ( InvalidArgumentException $error ) {
            return '';
        }
        wp_enqueue_script( 'email-countdown-timer-live', plugins_url( 'assets/live-countdown.js', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION, true );
        if ( ! is_admin() && '1' === get_option( Email_Countdown_Timer_Data_Settings::DATALAYER_OPTION, '0' ) ) {
            wp_enqueue_script( 'email-countdown-timer-datalayer', plugins_url( 'assets/timer-datalayer.js', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION, true );
        }
        wp_enqueue_style( 'email-countdown-timer-live', plugins_url( 'assets/live-countdown.css', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION );
        $remaining = max( 0, $deadline - ( $preview['now'] ?? time() ) );
        $mode = $config['schedule_mode'] ?? 'fixed';
        $not_before = 'sent' === $mode ? $deadline - $config['duration_minutes'] * 60 : 0;
        if ( $not_before ) $remaining = min( $remaining, $config['duration_minutes'] * 60 );
        $evergreen = 'evergreen' === $mode;
        $state_url = null === $preview && in_array( $mode, array( 'repeat', 'dates' ), true ) ? add_query_arg(
            array( 'ecd_action' => 'render', 'ecd' => $id, 'mode' => 'static' ), home_url( '/' )
        ) : '';
        $rollover = $state_url && Email_Countdown_Timer_Config::deadline( $config, $deadline ) > $deadline;
        // Match the image: omit days only below 24 hours, without adding days to hours.
        $values = array( 'd' => intdiv( $remaining, 86400 ), 'h' => intdiv( $remaining % 86400, 3600 ), 'm' => intdiv( $remaining % 3600, 60 ), 's' => $remaining % 60 );
        $omit_days = $config['hide_days'] && 0 === $values['d'];
        $labels = Email_Countdown_Timer_Config::labels( $config );
        $has_labels = Email_Countdown_Timer_Config::has_labels( $labels );
        $end_url = null !== $preview || empty( $config['expiry_image_id'] ) ? '' : add_query_arg( array( 'ecd_action' => 'render', 'ecd' => $id, 'mode' => 'end' ), home_url( '/' ) );
        $show_preview_end = ! empty( $preview['end_image'] ) && 0 === $remaining;
        $alt = Email_Countdown_Timer_Config::alt( $config, __( 'Countdown', 'tickloom-countdown-timers' ) );
        $style = '--ecd-bg:' . $config['bg'] . ';--ecd-digit:' . $config['dc'] . ';--ecd-label:' . $config['lc'] . ';';
        ob_start();
        ?>
        <div class="ecd-live" role="group" aria-label="<?php echo esc_attr( $alt ); ?>" style="<?php echo esc_attr( $style ); ?>" data-ecd-hide-days="<?php echo esc_attr( (string) $config['hide_days'] ); ?>" data-ecd-deadline="<?php echo esc_attr( (string) $deadline ); ?>" data-ecd-end-image="<?php echo esc_url( $end_url ); ?>"<?php if ( ! is_admin() && '1' === get_option( Email_Countdown_Timer_Data_Settings::DATALAYER_OPTION, '0' ) ) : ?> data-ecd-layer-id="<?php echo esc_attr( $id ); ?>"<?php endif; ?>
            <?php if ( $evergreen && null === $preview ) : ?>
                data-ecd-duration="<?php echo esc_attr( (string) ( $config['duration_minutes'] * 60 ) ); ?>" data-ecd-storage="<?php echo esc_attr( 'tickloom-ect:' . hash( 'sha256', home_url( '/' ) . '|' . $id . '|' . $config['duration_minutes'] ) ); ?>"
            <?php elseif ( $rollover ) : ?>
                data-ecd-schedule-url="<?php echo esc_url( $state_url ); ?>"
            <?php elseif ( $not_before ) : ?>
                data-ecd-not-before="<?php echo esc_attr( (string) $not_before ); ?>"
            <?php endif; ?>>
            <div class="ecd-live__stage">
                <?php if ( ! empty( $preview['end_image'] ) ) : ?>
                    <img class="ecd-live__end-image" data-ecd-preview-end src="<?php echo esc_attr( $preview['end_image'] ); ?>" alt="<?php echo esc_attr( $alt ); ?>"<?php echo $show_preview_end ? '' : ' hidden'; ?>>
                <?php endif; ?>
                <div class="ecd-live__digits<?php echo $omit_days ? ' ecd-live__digits--three' : ''; ?>" aria-hidden="true"<?php echo $show_preview_end ? ' hidden' : ''; ?>>
                    <?php foreach ( $values as $unit => $value ) : ?>
                        <div class="ecd-live__unit"<?php echo 'd' === $unit && $omit_days ? ' hidden' : ''; ?>>
                            <span class="ecd-live__number" data-ecd-unit="<?php echo esc_attr( $unit ); ?>" style="--ecd-length:<?php echo esc_attr( (string) max( 2, strlen( (string) $value ) ) ); ?>;"><?php echo esc_html( str_pad( (string) $value, 2, '0', STR_PAD_LEFT ) ); ?></span>
                            <?php if ( $has_labels ) : ?>
                                <span class="ecd-live__label" title="<?php echo esc_attr( $labels[ $unit ] ); ?>"><?php echo esc_html( $labels[ $unit ] ); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ( $evergreen && null === $preview ) : ?>
                <p class="ecd-live__deadline" data-ecd-start-note><?php echo esc_html__( 'The timer starts in this browser when local storage and JavaScript are available.', 'tickloom-countdown-timers' ); ?></p>
                <p class="ecd-live__deadline" data-ecd-local-deadline hidden><?php echo esc_html__( 'Deadline:', 'tickloom-countdown-timers' ); ?> <time></time></p>
            <?php else : ?>
                <p class="ecd-live__deadline"><?php echo esc_html__( 'Deadline:', 'tickloom-countdown-timers' ); ?> <time datetime="<?php echo esc_attr( $date->format( DATE_ATOM ) ); ?>"><?php echo esc_html( $date->format( 'Y-m-d H:i:s P' ) . ' (' . $config['tz'] . ')' ); ?></time></p>
                <p class="ecd-live__help"><?php echo esc_html__( 'Without JavaScript, these digits are a snapshot. Use the deadline above for the exact end time.', 'tickloom-countdown-timers' ); ?></p>
            <?php endif; ?>
        </div>
        <?php
        return (string) ob_get_clean();
    }
}
