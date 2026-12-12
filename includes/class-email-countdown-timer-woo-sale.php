<?php
/** Display the shop's existing sale deadline on opted-in simple products. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Email_Countdown_Timer_Woo_Sale {
    public const META = '_tickloom_sale_countdown';
    public const META_HIDE_LABEL = '_tickloom_sale_countdown_hide_label';
    private const API = 'tickloom-countdown-timers/v1';
    private static bool $printed = false;

    public static function register(): void {
        add_action( 'woocommerce_product_options_pricing', array( self::class, 'field' ) );
        add_action( 'woocommerce_admin_process_product_object', array( self::class, 'save' ) );
        add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
        add_action( 'woocommerce_single_product_summary', array( self::class, 'print_timer' ), 11 );
        add_filter( 'render_block_woocommerce/product-price', array( self::class, 'after_price_block' ), 10, 3 );
        add_action( 'rest_api_init', array( self::class, 'routes' ) );
    }

    public static function field(): void {
        global $product_object;
        if ( ! $product_object instanceof WC_Product ) {
            return;
        }
        echo '<div class="show_if_simple">';
        wp_nonce_field( 'tickloom_sale_countdown_' . $product_object->get_id(), 'tickloom_sale_countdown_nonce', false );
        woocommerce_wp_checkbox( array(
            'id' => self::META,
            'label' => __( 'Show Tickloom sale countdown', 'tickloom-countdown-timers' ),
            'description' => __( 'Display the time left beside the price during a scheduled sale for this simple product.', 'tickloom-countdown-timers' ),
            'value' => (string) $product_object->get_meta( self::META ),
        ) );
        echo '<input type="hidden" name="tickloom_sale_countdown_label_controls" value="1">';
        woocommerce_wp_checkbox( array(
            'id' => self::META_HIDE_LABEL,
            'label' => __( 'Hide the sale end date above the timer', 'tickloom-countdown-timers' ),
            'description' => __( 'Keep the countdown and hide the default Sale ends line on this product page.', 'tickloom-countdown-timers' ),
            'value' => (string) $product_object->get_meta( self::META_HIDE_LABEL ),
        ) );
        echo '</div>';
    }

    public static function save( WC_Product $product ): void {
        $nonce = isset( $_POST['tickloom_sale_countdown_nonce'] ) && is_string( $_POST['tickloom_sale_countdown_nonce'] )
            ? sanitize_text_field( wp_unslash( $_POST['tickloom_sale_countdown_nonce'] ) ) : '';
        if ( ! current_user_can( 'edit_post', $product->get_id() )
            || ! wp_verify_nonce( $nonce, 'tickloom_sale_countdown_' . $product->get_id() ) ) {
            return;
        }
        $selected = isset( $_POST['_tickloom_sale_countdown'] ) && is_string( $_POST['_tickloom_sale_countdown'] )
            ? sanitize_text_field( wp_unslash( $_POST['_tickloom_sale_countdown'] ) ) : '';
        if ( 'yes' === $selected && $product->is_type( 'simple' ) ) {
            $product->update_meta_data( self::META, 'yes' );
        } else {
            $product->delete_meta_data( self::META );
        }
        if ( isset( $_POST['tickloom_sale_countdown_label_controls'] ) && '1' === $_POST['tickloom_sale_countdown_label_controls'] ) {
            if ( $product->is_type( 'simple' ) && isset( $_POST['_tickloom_sale_countdown_hide_label'] ) && 'yes' === $_POST['_tickloom_sale_countdown_hide_label'] ) {
                $product->update_meta_data( self::META_HIDE_LABEL, 'yes' );
            } else {
                $product->delete_meta_data( self::META_HIDE_LABEL );
            }
        }
    }

    private static function product( int $id ): ?WC_Product {
        $post = $id > 0 ? get_post( $id ) : null;
        if ( ! $post || 'product' !== $post->post_type || 'publish' !== $post->post_status
            || '' !== $post->post_password || ! function_exists( 'wc_get_product' ) ) {
            return null;
        }
        $product = wc_get_product( $id );
        return $product && $product->is_type( 'simple' ) && 'yes' === $product->get_meta( self::META ) ? $product : null;
    }

    private static function current(): ?WC_Product {
        return is_singular( 'product' ) && ! is_embed() && ! is_feed() ? self::product( get_queried_object_id() ) : null;
    }

    public static function enqueue(): void {
        if ( ! self::current() ) {
            return;
        }
        wp_enqueue_style( 'email-countdown-timer-live', plugins_url( 'assets/live-countdown.css', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION );
        wp_enqueue_script( 'email-countdown-timer-woo-sale', plugins_url( 'assets/woo-sale.js', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
    }

    public static function print_timer(): void {
        // The markup escapes every dynamic attribute and string at output.
        echo self::markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public static function after_price_block( string $html, array $block, WP_Block $instance ): string {
        $id = (int) ( $instance->context['postId'] ?? 0 );
        return $id > 0 && $id === get_queried_object_id() ? $html . self::markup() : $html;
    }

    private static function markup(): string {
        if ( self::$printed || ! ( $product = self::current() ) ) {
            return '';
        }
        self::$printed = true;
        $url = wp_make_link_relative( rest_url( self::API . '/sale/' . $product->get_id() ) );
        $deadline_class = 'ecd-live__deadline' . ( 'yes' === $product->get_meta( self::META_HIDE_LABEL ) ? ' ecd-woo-sale__label-sr-only' : '' );
        ob_start();
        ?>
        <section class="ecd-live ecd-woo-sale" data-ecd-woo-sale="<?php echo esc_url( $url ); ?>" hidden aria-label="<?php esc_attr_e( 'WooCommerce sale countdown', 'tickloom-countdown-timers' ); ?>">
            <p class="<?php echo esc_attr( $deadline_class ); ?>"><?php esc_html_e( 'Sale ends', 'tickloom-countdown-timers' ); ?> <time></time></p>
            <div class="ecd-live__digits" aria-hidden="true">
                <?php foreach ( array( 'd' => __( 'Days', 'tickloom-countdown-timers' ), 'h' => __( 'Hours', 'tickloom-countdown-timers' ), 'm' => __( 'Minutes', 'tickloom-countdown-timers' ), 's' => __( 'Seconds', 'tickloom-countdown-timers' ) ) as $unit => $label ) : ?>
                    <div class="ecd-live__unit"><span class="ecd-live__number" data-sale-unit="<?php echo esc_attr( $unit ); ?>">00</span><span class="ecd-live__label"><?php echo esc_html( $label ); ?></span></div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
        return (string) ob_get_clean();
    }

    public static function routes(): void {
        if ( ! function_exists( 'wc_get_product' ) ) {
            return;
        }
        register_rest_route( self::API, '/sale/(?P<id>[1-9][0-9]{0,18})', array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => array( self::class, 'state' ),
            'permission_callback' => '__return_true',
        ) );
    }

    public static function state( WP_REST_Request $request ): WP_REST_Response {
        $now = (int) floor( microtime( true ) * 1000 );
        $data = array( 'now' => $now, 'end' => 0, 'start' => 0, 'showLabel' => true );
        $product = self::product( (int) ( $request->get_url_params()['id'] ?? 0 ) );
        if ( $product ) {
            $data['showLabel'] = 'yes' !== $product->get_meta( self::META_HIDE_LABEL );
            $start = $product->get_date_on_sale_from();
            $end = $product->get_date_on_sale_to();
            $sale = $product->get_sale_price();
            $regular = $product->get_regular_price();
            // Read native dates even if scheduled sales cron has not switched the stored price yet.
            if ( $end && is_numeric( $sale ) && is_numeric( $regular ) && (float) $sale >= 0 && (float) $sale < (float) $regular ) {
                $until = $end->getTimestamp() * 1000;
                $from = $start ? $start->getTimestamp() * 1000 : 0;
                if ( $until > $now && $until > $from ) {
                    if ( $from > $now ) {
                        $data['start'] = $from;
                    } else {
                        $data['end'] = $until;
                    }
                }
            }
        }
        return new WP_REST_Response( $data, 200, array( 'Cache-Control' => 'private, no-store, max-age=0' ) );
    }
}
