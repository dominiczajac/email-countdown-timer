<?php
/**
 * Device-sized, authenticated design previews for the editor.
 *
 * @package Tickloom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Keep the preview workspace separate from the public embedding path. */
final class Email_Countdown_Timer_Design_Preview {
	private const HANDLE = 'tickloom-countdown-timers-design-preview';

	public static function assets(): void {
		wp_enqueue_style( self::HANDLE, plugins_url( 'assets/admin-preview.css', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION );
		wp_enqueue_script( self::HANDLE, plugins_url( 'assets/admin-preview.js', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION, true );
	}

	public static function panel( string $editor, array $post, array $options = array(), string $fields = '' ): void {
		?>
		<section class="tickloom-live-preview" data-tickloom-live-preview data-editor="<?php echo esc_attr( $editor ); ?>"
			data-preview-url="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
			data-preview-post="<?php echo esc_attr( wp_json_encode( $post ) ); ?>" data-preview-fields="<?php echo esc_attr( $fields ); ?>"
			data-frame-title="<?php esc_attr_e( 'Unsaved design preview', 'tickloom-countdown-timers' ); ?>"
			data-loading="<?php esc_attr_e( 'Updating preview…', 'tickloom-countdown-timers' ); ?>"
			data-ready="<?php esc_attr_e( 'Preview updated. Changes are unsaved.', 'tickloom-countdown-timers' ); ?>"
			data-error="<?php esc_attr_e( 'Preview could not be updated. Check the editor fields and try again.', 'tickloom-countdown-timers' ); ?>">
			<dialog open aria-labelledby="tickloom-design-preview-title">
				<h2 id="tickloom-design-preview-title"><?php esc_html_e( 'Live preview', 'tickloom-countdown-timers' ); ?></h2>
				<div class="tickloom-preview-toolbar">
					<label><?php esc_html_e( 'Viewport', 'tickloom-countdown-timers' ); ?>
						<select data-preview-size>
							<option value="390"><?php esc_html_e( 'Mobile · 390 px', 'tickloom-countdown-timers' ); ?></option>
							<option value="768"><?php esc_html_e( 'Tablet · 768 px', 'tickloom-countdown-timers' ); ?></option>
							<option value="1280"><?php esc_html_e( 'Desktop · 1280 px', 'tickloom-countdown-timers' ); ?></option>
						</select>
					</label>
					<?php foreach ( $options as $name => list( $label, $choices ) ) : ?>
						<label><?php echo esc_html( $label ); ?>
							<select name="<?php echo esc_attr( $name ); ?>" data-preview-option>
								<?php foreach ( $choices as $value => $title ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $title ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					<?php endforeach; ?>
					<button type="button" class="button" data-preview-expand><?php esc_html_e( 'Expand preview', 'tickloom-countdown-timers' ); ?></button>
					<button type="button" class="button" data-preview-close><?php esc_html_e( 'Close preview', 'tickloom-countdown-timers' ); ?></button>
					<button type="button" class="button" data-preview-refresh><?php esc_html_e( 'Refresh', 'tickloom-countdown-timers' ); ?></button>
				</div>
				<div class="tickloom-preview-stage" data-preview-stage></div>
				<p role="status" data-preview-status></p>
				<noscript><p><?php esc_html_e( 'Enable JavaScript to see the live preview.', 'tickloom-countdown-timers' ); ?></p></noscript>
			</dialog>
		</section>
		<?php
	}

	/** Print only the styles and scripts used by this isolated admin document. */
	public static function print_styles( array $handles = array() ): void {
		wp_print_styles( array_merge( array( self::HANDLE ), $handles ) );
	}

	public static function print_scripts( array $handles = array() ): void {
		// The isolated document uses only the explicitly selected script handles.
		wp_scripts()->do_items( array_merge( $handles, array( self::HANDLE ) ) );
	}

	public static function headers(): void {
		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Referrer-Policy: no-referrer' );
		header( "Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-src 'self'; frame-ancestors 'self'; base-uri 'none'; form-action 'none'; sandbox allow-scripts" );
	}

	public static function choice( string $name, array $allowed ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- These display-only fields are read after the editor's nonce and capability checks.
		$value = isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? sanitize_key( wp_unslash( $_POST[ $name ] ) ) : '';
		return in_array( $value, $allowed, true ) ? $value : $allowed[0];
	}
}
