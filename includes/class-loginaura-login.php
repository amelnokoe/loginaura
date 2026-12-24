<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Login
 * Hooks into wp-login.php and applies the saved look.
 *
 * The look is a handful of CSS custom properties set on the login page body; assets/css/login.css
 * does the rest. Every saved value is validated again here before it reaches the page.
 */
class LoginAura_Login {

    private static $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->hooks();
        }
        return self::$instance;
    }

    private function hooks(): void {
        add_filter( 'login_headerurl',       [ $this, 'logo_url' ] );
        add_filter( 'login_headertext',      [ $this, 'logo_title' ] );
        add_action( 'login_enqueue_scripts', [ $this, 'enqueue' ] );
        add_filter( 'login_title',           [ $this, 'page_title' ] );
        add_filter( 'login_message',         [ $this, 'tagline' ] );
        add_action( 'login_footer',          [ $this, 'footer' ] );
        add_filter( 'wp_login_errors',       [ $this, 'maybe_hide_errors' ] );
        add_filter( 'lostpassword_errors',   [ $this, 'hide_lost_password_errors' ], 100, 2 );
        add_filter( 'login_body_class',      [ $this, 'body_class' ] );
        add_filter( 'gettext',               [ $this, 'button_label' ], 10, 3 );
    }

    // ── Logo link and text ──
    public function logo_url(): string {
        $url = loginaura()->get( 'logo_link_url' );
        return $url ? esc_url_raw( $url ) : home_url();
    }

    public function logo_title(): string {
        return loginaura()->get( 'logo_link_title' ) ?: get_bloginfo( 'name' );
    }

    // ── Browser tab title ──
    public function page_title(): string {
        return loginaura()->get( 'page_title' ) ?: ( get_bloginfo( 'name' ) . ' — ' . __( 'Log in', 'loginaura' ) );
    }

    // ── Line under the logo ──
    public function tagline( $message ) {
        $tagline = trim( (string) loginaura()->get( 'tagline', '' ) );
        if ( '' === $tagline || ! is_string( $message ) ) {
            return $message;
        }
        return '<p class="loginaura-tagline">' . esc_html( $tagline ) . '</p>' . $message;
    }

    // ── Submit button wording ──
    public function button_label( $translation, $text, $domain ) {
        if ( 'default' !== $domain || 'Log In' !== $text ) {
            return $translation;
        }
        $label = trim( (string) loginaura()->get( 'button_label', '' ) );
        if ( '' === $label || ! $this->is_login_screen() ) {
            return $translation;
        }
        return $label;
    }

    private function is_login_screen(): bool {
        global $pagenow;
        return 'wp-login.php' === $pagenow;
    }

    // ── Body classes ──
    public function body_class( array $classes ): array {
        $s         = loginaura()->all();
        $classes[] = 'loginaura-active';
        $classes[] = 'loginaura-theme-' . sanitize_html_class( (string) ( $s['theme'] ?? 'aura' ) );
        $classes[] = LoginAura_Settings::is_dark( (string) $s['card_bg_color'] ) ? 'loginaura-tone-dark' : 'loginaura-tone-light';
        return $classes;
    }

    // ── Styles ──
    public function enqueue(): void {
        wp_enqueue_style( 'loginaura-login', LOGINAURA_URL . 'assets/css/login.css', [], LOGINAURA_VERSION );
        wp_add_inline_style( 'loginaura-login', $this->build_dynamic_css() );
    }

    // ── Turn the saved settings into CSS ──
    private function build_dynamic_css(): string {
        $s = loginaura()->all();
        $d = LoginAura_Settings::defaults();

        $color = static function ( string $key ) use ( $s, $d ): string {
            return LoginAura_Settings::css_color( $s[ $key ] ?? '', (string) $d[ $key ] );
        };

        $accent  = $color( 'accent_color' );
        $card_bg = $color( 'card_bg_color' );

        $vars = [
            '--la-card'          => $card_bg,
            '--la-border'        => $color( 'card_border_color' ),
            '--la-radius'        => LoginAura_Settings::clamp_int( $s['card_border_radius'], 0, 40 ) . 'px',
            '--la-width'         => LoginAura_Settings::clamp_int( $s['card_width'], 280, 600 ) . 'px',
            '--la-accent'        => $accent,
            '--la-accent-fg'     => $color( 'button_text_color' ),
            '--la-accent-soft'   => $this->with_alpha( $accent, 0.12 ),
            '--la-accent-ring'   => $this->with_alpha( $accent, 0.35 ),
            '--la-btn-radius'    => LoginAura_Settings::clamp_int( $s['button_radius'], 0, 50 ) . 'px',
            '--la-label'         => $color( 'label_color' ),
            '--la-input-bg'      => $color( 'input_bg_color' ),
            '--la-input-border'  => $color( 'input_border_color' ),
            '--la-input-text'    => $color( 'input_text_color' ),
            '--la-link'          => $color( 'link_color' ),
            '--la-link-hover'    => $color( 'link_hover_color' ),
            '--la-shadow'        => ! empty( $s['card_shadow'] )
                ? '0 1px 2px rgba(15,23,42,.06), 0 18px 40px -18px rgba(15,23,42,.28)'
                : 'none',
        ];

        $css = 'body.login{';
        foreach ( $vars as $name => $value ) {
            $css .= $name . ':' . $value . ';';
        }
        $css .= '}';

        // Background
        $bg_type = (string) ( $s['bg_type'] ?? 'color' );
        if ( 'image' === $bg_type && ! empty( $s['bg_image_url'] ) ) {
            $css .= "html,body.login{background:url('" . esc_url( $s['bg_image_url'] ) . "') center center / cover no-repeat !important;}";
        } elseif ( 'gradient' === $bg_type ) {
            $css .= sprintf(
                'html,body.login{background:linear-gradient(%ddeg,%s,%s) !important;}',
                LoginAura_Settings::clamp_int( $s['bg_gradient_angle'], 0, 360 ),
                LoginAura_Settings::css_color( $s['bg_gradient_from'] ?? '', $d['bg_gradient_from'] ),
                LoginAura_Settings::css_color( $s['bg_gradient_to'] ?? '', $d['bg_gradient_to'] )
            );
        } else {
            $css .= 'html,body.login{background:' . $color( 'bg_color' ) . ' !important;}';
        }

        // Logo
        if ( ! empty( $s['logo_url'] ) ) {
            $css .= sprintf(
                "#login h1 a,.login h1 a{background-image:url('%s') !important;background-size:contain !important;background-repeat:no-repeat !important;background-position:center !important;width:%dpx !important;height:%dpx !important;display:block !important;margin:0 auto 8px !important;text-indent:-9999px !important;box-shadow:none !important;border-radius:0 !important;}",
                esc_url( $s['logo_url'] ),
                LoginAura_Settings::clamp_int( $s['logo_width'], 40, 400 ),
                LoginAura_Settings::clamp_int( $s['logo_height'], 20, 200 )
            );
        } elseif ( ! empty( $s['hide_wp_logo'] ) ) {
            $css .= '#login h1 a,.login h1 a{background-image:none !important;}';
        }

        // Optional effects (off in the Aura look)
        if ( ! empty( $s['show_grid'] ) ) {
            $grid = $this->with_alpha( $accent, 0.05 );
            $css .= "body.login::before{content:'';position:fixed;inset:0;z-index:0;pointer-events:none;background-image:linear-gradient({$grid} 1px,transparent 1px),linear-gradient(90deg,{$grid} 1px,transparent 1px);background-size:48px 48px;}";
        }
        if ( ! empty( $s['show_glow'] ) ) {
            $glow = $this->with_alpha( $accent, 0.1 );
            $css .= "body.login::after{content:'';position:fixed;width:600px;height:600px;top:-200px;left:50%;transform:translateX(-50%);background:radial-gradient(circle,{$glow} 0%,transparent 70%);pointer-events:none;z-index:0;}";
        }
        if ( ! empty( $s['show_shimmer_line'] ) ) {
            $css .= ".login form#loginform::before,.login form#lostpasswordform::before{content:'';position:absolute;top:0;left:10%;right:10%;height:1px;background:linear-gradient(90deg,transparent,{$accent},transparent);}";
        }
        if ( ! empty( $s['show_badge'] ) && '' !== trim( (string) $s['badge_text'] ) ) {
            $css .= "#login::before{content:'" . LoginAura_Settings::css_string( $s['badge_text'] ) . "';}";
        } else {
            $css .= '#login::before{display:none;}';
        }

        // Hide toggles
        if ( empty( $s['show_lost_password'] ) ) { $css .= '#nav a[href*="lostpassword"]{display:none !important;}'; }
        if ( empty( $s['show_back_to_site'] ) )  { $css .= '#backtoblog{display:none !important;}'; }
        if ( empty( $s['show_remember_me'] ) )   { $css .= '.login .forgetmenot{display:none !important;}'; }
        if ( empty( $s['show_register_link'] ) ) { $css .= '#nav a[href*="action=register"]{display:none !important;}'; }

        // The site owner's own CSS comes last. It is text from an administrator; tags are stripped.
        $css .= wp_strip_all_tags( (string) ( $s['custom_css'] ?? '' ) );

        return $css;
    }

    // ── Footer ──
    public function footer(): void {
        $s    = loginaura()->all();
        $text = trim( (string) ( $s['custom_footer_text'] ?? '' ) );

        if ( '' !== $text ) {
            echo '<p class="loginaura-footer-custom">' . wp_kses_post( $text ) . '</p>';
        }
        // The credit link is shown only when the site owner has switched it on.
        if ( ! empty( $s['loginaura_badge'] ) ) {
            echo '<p class="loginaura-credit"><a href="' . esc_url( 'https://ksnstudio.com/login-aura/' ) . '" target="_blank" rel="noopener">'
                . esc_html__( 'Login page by Login Aura', 'loginaura' ) . '</a></p>';
        }
    }

    // ── Replace the wrong-username / wrong-password messages with one general message ──
    // Works on the error codes, so lockouts and other notices keep their own wording.
    public function maybe_hide_errors( $errors ) {
        if ( ! $errors instanceof WP_Error || ! loginaura()->get( 'hide_login_errors' ) ) {
            return $errors;
        }
        $hit = false;
        foreach ( [ 'incorrect_password', 'invalid_username', 'invalid_email', 'invalidcombo' ] as $code ) {
            if ( $errors->get_error_message( $code ) ) {
                $errors->remove( $code );
                $hit = true;
            }
        }
        if ( $hit ) {
            $message = trim( (string) loginaura()->get( 'generic_error_message', '' ) );
            if ( '' === $message ) {
                $message = __( 'The details you entered are not right. Please try again.', 'loginaura' );
            }
            $errors->add( 'loginaura_generic', esc_html( $message ) );
        }
        return $errors;
    }

    // ── Lost password: an unknown name or address must look the same as a known one ──
    public function hide_lost_password_errors( $errors, $user_data = false ) {
        global $pagenow;

        if ( ! $errors instanceof WP_Error || ! loginaura()->get( 'hide_login_errors' ) ) {
            return $errors;
        }
        $posted = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];
        if ( $user_data || 'wp-login.php' !== $pagenow || ! $posted || $errors->get_error_message( 'empty_username' ) ) {
            return $this->maybe_hide_errors( $errors );
        }
        foreach ( [ 'invalid_username', 'invalid_email', 'invalidcombo' ] as $code ) {
            $errors->remove( $code );
        }
        if ( $errors->has_errors() ) {
            return $errors;
        }
        // WordPress would still report "no account" after this filter, so go where a real request goes.
        $to = ! empty( $_REQUEST['redirect_to'] ) && is_string( $_REQUEST['redirect_to'] ) // phpcs:ignore WordPress.Security.NonceVerification
            ? wp_unslash( $_REQUEST['redirect_to'] ) // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- wp_safe_redirect checks it.
            : 'wp-login.php?checkemail=confirm';
        wp_safe_redirect( $to );
        exit;
    }

    // ── Colour with an opacity, as rgba() ──
    private function with_alpha( string $color, float $alpha ): string {
        $rgb = LoginAura_Settings::to_rgb( $color );
        if ( null === $rgb ) {
            return 'rgba(79,70,229,' . $alpha . ')';
        }
        return sprintf( 'rgba(%d,%d,%d,%s)', $rgb[0], $rgb[1], $rgb[2], $alpha );
    }
}
