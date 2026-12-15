<?php
/** Optional copy and display rules for WordPress embeds, never the public image response. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/url-rules.php';

final class Email_Countdown_Timer_Website {
    public const TEXT_LIMIT = 4096;
    public const RULE_LIMIT = 8192;

    public static function text_html( string $value ): string {
        if ( '' === trim( $value ) || strlen( $value ) > self::TEXT_LIMIT ) {
            return '';
        }
        $styles = array_fill_keys( array( 'style' ), true );
        $allowed = array_fill_keys( array( 'p', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'small', 'sub', 'sup', 'ul', 'ol', 'li', 'blockquote', 'h2', 'h3', 'h4' ), $styles );
        $allowed['br'] = array();
        $allowed['img'] = array_fill_keys( array( 'src', 'alt', 'class', 'width', 'height' ), true );
        $allowed['a'] = $styles + array( 'href' => true, 'title' => true );
        $typography = static fn() => array( 'color', 'background-color', 'font-family', 'font-size', 'font-weight', 'font-style', 'line-height', 'text-align', 'text-decoration' );
        add_filter( 'safe_style_css', $typography, PHP_INT_MAX );
        try {
            $html = wp_kses( $value, $allowed, array( 'http', 'https', 'mailto', 'tel' ) );
        } finally {
            remove_filter( 'safe_style_css', $typography, PHP_INT_MAX );
        }
        if ( false === stripos( $html, '<img' ) ) {
            return $html;
        }
        // Keep pasted HTML within the same local media boundary as the picker.
        $base = trailingslashit( wp_get_upload_dir()['baseurl'] );
        $local = str_starts_with( $base, home_url( '/' ) );
        $tags = new WP_HTML_Tag_Processor( $html );
        while ( $tags->next_tag( 'IMG' ) ) {
            $src = $tags->get_attribute( 'src' );
            if ( ! $local || ! is_string( $src ) || ! str_starts_with( $src, $base )
                || preg_match( '~(?:^|/)[.]{1,2}(?:/|$)|[\\\\\x00-\x1f]~', rawurldecode( $src ) ) ) {
                $tags->remove_attribute( 'src' );
            }
        }
        return $tags->get_updated_html();
    }

    public static function parse_rules( string $raw ): ?array {
        if ( strlen( $raw ) > self::RULE_LIMIT ) {
            return null;
        }
        $rules = array();
        $regex = 0;
        $lines = Email_Countdown_Timer_Url_Rules::lines( $raw );
        if ( null === $lines ) {
            return null;
        }
        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( '' === $line ) {
                continue;
            }
            $rule = Email_Countdown_Timer_Url_Rules::line( $line, Email_Countdown_Timer_Url_Rules::path(...) );
            if ( null === $rule || ( 'regex' === $rule[0] && ++$regex > Email_Countdown_Timer_Url_Rules::MAX_REGEX ) ) {
                return null;
            }
            $rules[] = $rule;
        }
        return strlen( self::rules_text( $rules ) ) <= self::RULE_LIMIT ? $rules : null;
    }

    public static function rules_text( array $rules ): string {
        return implode( "\n", array_map( array( Email_Countdown_Timer_Url_Rules::class, 'text' ), $rules ) );
    }

    public static function visible( array $timer ): bool {
        $include = $timer['website_include'] ?? array();
        $exclude = $timer['website_exclude'] ?? array();
        if ( ! is_array( $include ) || ! is_array( $exclude ) ) {
            return false;
        }
        if ( ( ! $include && ! $exclude ) || is_admin() ) {
            return true;
        }
        global $wp;
        $home = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
        $path = Email_Countdown_Timer_Url_Rules::path( rtrim( is_string( $home ) ? $home : '', '/' ) . '/' . ltrim( (string) ( $wp->request ?? '' ), '/' ) );
        $id = is_singular() ? get_queried_object_id() : 0;
        return ! Email_Countdown_Timer_Url_Rules::matches( $exclude, $path, $id, true )
            && ( ! $include || Email_Countdown_Timer_Url_Rules::matches( $include, $path, $id ) );
    }

    /** The center is existing trusted timer markup. Surrounding text is sanitized separately. */
    public static function wrap( string $timer, array $settings ): string {
        if ( '' === $timer ) {
            return '';
        }
        $prefix = self::text_html( (string) ( $settings['website_prefix'] ?? '' ) );
        $suffix = self::text_html( (string) ( $settings['website_suffix'] ?? '' ) );
        $mode = $settings['schedule_mode'] ?? 'fixed';
        $expiry = '';
        if ( ! empty( $settings['website_hide_expired'] ) && isset( $settings['preview_end'] ) ) {
            $expiry = ' data-ecd-hide-at="' . esc_attr( (string) $settings['preview_end'] ) . '"';
        } elseif ( ! empty( $settings['website_hide_expired'] ) && ! is_admin() && ! in_array( $mode, array( 'repeat', 'shipping' ), true ) ) {
            if ( 'evergreen' === $mode ) {
                $expiry = ' data-ecd-hide-evergreen';
            } else {
                try {
                    $config = Email_Countdown_Timer_Config::normalize( $settings );
                    // A list ends only after its last scheduled occurrence.
                    $until = Email_Countdown_Timer_Config::deadline( $config, 'dates' === $mode ? PHP_INT_MAX : time() );
                } catch ( InvalidArgumentException $error ) {
                    return '';
                }
                if ( $until <= time() ) {
                    return '';
                }
                $expiry = ' data-ecd-hide-at="' . esc_attr( (string) $until ) . '"';
                wp_enqueue_script( 'ecd-refresh', plugins_url( 'assets/countdown.js', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION, true );
            }
        }
        if ( '' === $prefix && '' === $suffix && '' === $expiry ) {
            return $timer;
        }
        wp_enqueue_style( 'email-countdown-timer-website', plugins_url( 'assets/website-timer.css', EMAIL_COUNTDOWN_TIMER_FILE ), array(), EMAIL_COUNTDOWN_TIMER_VERSION );
        if ( is_admin() ) {
            wp_print_styles( 'email-countdown-timer-website' );
        }
        return '<div class="ecd-website"' . $expiry . '>'
            . ( '' === $prefix ? '' : '<div class="ecd-website__text ecd-website__prefix">' . $prefix . '</div>' )
            . '<div class="ecd-website__timer">' . $timer . '</div>'
            . ( '' === $suffix ? '' : '<div class="ecd-website__text ecd-website__suffix">' . $suffix . '</div>' ) . '</div>';
    }
}
