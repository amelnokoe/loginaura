<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Login
 * Hooks into wp-login.php and applies all visual customizations.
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
        // Logo
        add_filter( 'login_headerurl',  [ $this, 'logo_url' ] );
        add_filter( 'login_headertext', [ $this, 'logo_title' ] );

        // Styles + fonts
        add_action( 'login_enqueue_scripts', [ $this, 'enqueue' ] );

        // Page title
        add_filter( 'login_title', [ $this, 'page_title' ] );

        // Custom footer
        add_action( 'login_footer', [ $this, 'footer' ] );

        // Hide login errors
        add_filter( 'login_errors', [ $this, 'maybe_hide_errors' ] );

        // Body class for theme
        add_filter( 'login_body_class', [ $this, 'body_class' ] );

        // Hide WP logo — injected via inline style on login_enqueue_scripts
        // (handled inside enqueue() below to avoid raw echo <style> tags)
    }

    // ── Logo URL ──
    public function logo_url(): string {
        $url = loginaura()->get( 'logo_link_url' );
        return $url ?: home_url();
    }

    // ── Logo alt text ──
    public function logo_title(): string {
        return loginaura()->get( 'logo_link_title' ) ?: get_bloginfo( 'name' );
    }

    // ── Page title ──
    public function page_title(): string {
        return loginaura()->get( 'page_title' ) ?: ( get_bloginfo( 'name' ) . ' — Login' );
    }

    // ── Body classes ──
    public function body_class( array $classes ): array {
        $classes[] = 'loginaura-active';
        $classes[] = 'loginaura-theme-' . loginaura()->get( 'theme', 'dark' );
        return $classes;
    }

    // ── Enqueue styles ──
    public function enqueue(): void {
        wp_enqueue_style(
            'loginaura-fonts',
            LOGINAURA_URL . 'assets/fonts/fonts.css',
            [],
            LOGINAURA_VERSION
        );

        wp_enqueue_style(
            'loginaura-login',
            LOGINAURA_URL . 'assets/css/login.css',
            [ 'loginaura-fonts' ],
            LOGINAURA_VERSION
        );

        // Inline dynamic CSS (colors, logo, etc.)
        // All values in build_dynamic_css() are individually escaped with
        // esc_attr(), esc_url(), absint(), and esc_js() before interpolation.
        $dynamic_css = $this->build_dynamic_css();
        wp_add_inline_style( 'loginaura-login', $dynamic_css );

        // Hide WP logo via inline style (avoids raw echo <style> tags)
        if ( loginaura()->get( 'hide_wp_logo' ) ) {
            wp_add_inline_style( 'loginaura-login', '#login h1 a { background-image: none !important; }' );
        }
    }

    // ── Build dynamic CSS from settings ──
    private function build_dynamic_css(): string {
        $s = loginaura()->all();

        // If using a preset theme, merge preset values
        if ( in_array( $s['theme'], [ 'dark', 'light', 'minimal' ], true ) ) {
            $preset = loginaura()->theme_preset( $s['theme'] );
            $s      = array_merge( $s, $preset );
        }

        $logo_css     = '';
        $badge_css    = '';
        $bg_css       = '';
        $grid_css     = '';
        $glow_css     = '';

        // Logo
        if ( ! empty( $s['logo_url'] ) ) {
            $w        = absint( $s['logo_width'] );
            $h        = absint( $s['logo_height'] );
            $logo_url = esc_url( $s['logo_url'] );
            $logo_css = "
#login h1 a, .login h1 a {
    background-image: url('{$logo_url}') !important;
    background-size: contain !important;
    background-repeat: no-repeat !important;
    background-position: center !important;
    width: {$w}px !important;
    height: {$h}px !important;
    display: block !important;
    margin: 0 auto 8px !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    text-indent: -9999px !important;
}";
        }

        // Badge
        if ( ! empty( $s['show_badge'] ) && ! empty( $s['badge_text'] ) ) {
            $badge_text  = esc_js( $s['badge_text'] );
            $accent      = esc_attr( $s['accent_color'] );
            $badge_css   = "
#login::before {
    content: '{$badge_text}';
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 20px; width: fit-content;
    padding: 5px 16px;
    background: " . $this->hex_to_rgba( $accent, 0.07 ) . ";
    border: 1px solid " . $this->hex_to_rgba( $accent, 0.22 ) . ";
    border-radius: 100px;
    font-size: 11px; font-weight: 700; color: {$accent};
    letter-spacing: 0.08em; text-transform: uppercase;
    font-family: 'DM Sans', sans-serif;
}";
        }

        // Background
        if ( $s['bg_type'] === 'image' && ! empty( $s['bg_image_url'] ) ) {
            $bg_url = esc_url( $s['bg_image_url'] );
            $bg_css = "html, body.login { background: url('{$bg_url}') center center / cover no-repeat !important; }";
        } elseif ( $s['bg_type'] === 'gradient' ) {
            $from   = esc_attr( $s['bg_gradient_from'] );
            $to     = esc_attr( $s['bg_gradient_to'] );
            $angle  = absint( $s['bg_gradient_angle'] );
            $bg_css = "html, body.login { background: linear-gradient({$angle}deg, {$from}, {$to}) !important; }";
        } else {
            $bg     = esc_attr( $s['bg_color'] );
            $bg_css = "html, body.login { background: {$bg} !important; }";
        }

        // Grid
        if ( ! empty( $s['show_grid'] ) ) {
            $accent    = esc_attr( $s['accent_color'] );
            $grid_rgba = $this->hex_to_rgba( $accent, 0.025 );
            $grid_css  = "
body.login::before {
    content: '';
    position: fixed; inset: 0; z-index: 0; pointer-events: none;
    background-image: linear-gradient({$grid_rgba} 1px, transparent 1px), linear-gradient(90deg, {$grid_rgba} 1px, transparent 1px);
    background-size: 48px 48px;
}";
        }

        // Glow
        if ( ! empty( $s['show_glow'] ) ) {
            $accent    = esc_attr( $s['accent_color'] );
            $glow_rgba = $this->hex_to_rgba( $accent, 0.06 );
            $glow_css  = "
body.login::after {
    content: '';
    position: fixed;
    width: 600px; height: 600px;
    top: -200px; left: 50%; transform: translateX(-50%);
    background: radial-gradient(circle, {$glow_rgba} 0%, transparent 70%);
    pointer-events: none; z-index: 0;
}";
        }

        // Card
        $card_bg     = esc_attr( $s['card_bg_color'] );
        $card_border = esc_attr( $s['card_border_color'] );
        $card_radius = absint( $s['card_border_radius'] );
        $card_width  = absint( $s['card_width'] );
        $card_shadow = ! empty( $s['card_shadow'] ) ? '0 32px 64px rgba(0,0,0,0.5)' : 'none';

        // Shimmer
        $shimmer_css = '';
        if ( ! empty( $s['show_shimmer_line'] ) ) {
            $accent      = esc_attr( $s['accent_color'] );
            $shimmer_css = "
.login form#loginform::before, .login form#lostpasswordform::before {
    content: '' !important; position: absolute !important;
    top: 0; left: 10%; right: 10% !important; height: 1px !important;
    background: linear-gradient(90deg, transparent, {$accent}, transparent) !important;
}";
        }

        // Input / button colors
        $accent         = esc_attr( $s['accent_color'] );
        $accent_rgba10  = $this->hex_to_rgba( $s['accent_color'], 0.1 );
        $accent_rgba30  = $this->hex_to_rgba( $s['accent_color'], 0.3 );
        $accent_rgba45  = $this->hex_to_rgba( $s['accent_color'], 0.45 );
        $accent_rgba25  = $this->hex_to_rgba( $s['accent_color'], 0.25 );
        $btn_text       = esc_attr( $s['button_text_color'] );
        $btn_radius     = absint( $s['button_radius'] );
        $btn_label      = esc_attr( $s['button_label'] );
        $input_bg       = esc_attr( $s['input_bg_color'] );
        $input_border   = esc_attr( $s['input_border_color'] );
        $input_text     = esc_attr( $s['input_text_color'] );
        $label_color    = esc_attr( $s['label_color'] );
        $link_color     = esc_attr( $s['link_color'] );
        $link_hover     = esc_attr( $s['link_hover_color'] );

        // Hide toggles
        $lost_pw_css   = empty( $s['show_lost_password'] )   ? '#nav a[href*="lost"]{display:none!important}' : '';
        $backsite_css  = empty( $s['show_back_to_site'] )    ? '#backtoblog{display:none!important}' : '';
        $remember_css  = empty( $s['show_remember_me'] )     ? '.login .forgetmenot{display:none!important}' : '';
        $register_css  = empty( $s['show_register_link'] )   ? '#nav a[href*="register"]{display:none!important}' : '';

        // Custom footer text CSS
        $footer_css    = '';
        if ( ! empty( $s['custom_footer_text'] ) ) {
            $footer_css = '.loginaura-footer-custom{display:block!important}';
        }

        // Custom CSS
        $custom_css = wp_strip_all_tags( $s['custom_css'] ?? '' );

        return "
/* ── LoginAura Dynamic CSS ── */
{$bg_css}
{$grid_css}
{$glow_css}
{$logo_css}
{$badge_css}

#login { width: {$card_width}px !important; }

.login form#loginform,
.login form#lostpasswordform,
.login form#registerform {
    background: {$card_bg} !important;
    border: 1px solid {$card_border} !important;
    border-radius: {$card_radius}px !important;
    box-shadow: {$card_shadow} !important;
    position: relative !important; overflow: hidden !important;
}
{$shimmer_css}

.login form label, .login label[for] { color: {$label_color} !important; }

.login input[type='text'],
.login input[type='password'],
.login input[type='email'] {
    background: {$input_bg} !important;
    border: 1px solid {$input_border} !important;
    color: {$input_text} !important;
}
.login input[type='text']:focus,
.login input[type='password']:focus,
.login input[type='email']:focus {
    border-color: {$accent} !important;
    box-shadow: 0 0 0 3px {$accent_rgba10} !important;
}

.login input#wp-submit, .login input[type='submit'] {
    background: {$accent} !important;
    color: {$btn_text} !important;
    border-radius: {$btn_radius}px !important;
    box-shadow: 0 4px 20px {$accent_rgba30} !important;
}
.login input#wp-submit:hover, .login input[type='submit']:hover {
    box-shadow: 0 8px 30px {$accent_rgba45} !important;
    background: {$accent} !important;
}
.login input#wp-submit:focus { box-shadow: 0 0 0 3px {$accent_rgba25} !important; }

#nav a, #backtoblog a, .login #nav a, .login #backtoblog a { color: {$link_color} !important; }
#nav a:hover, #backtoblog a:hover { color: {$link_hover} !important; }

{$lost_pw_css}
{$backsite_css}
{$remember_css}
{$register_css}
{$footer_css}

/* Custom CSS */
{$custom_css}
";
    }

    // ── Footer ──
    public function footer(): void {
        $s           = loginaura()->all();
        $custom_text = $s['custom_footer_text'] ?? '';
        $show_badge  = $s['loginaura_badge'] ?? true;

        if ( $custom_text ) {
            echo '<p class="loginaura-footer-custom" style="text-align:center;color:#4a7060;font-size:12px;margin-top:16px;">' . wp_kses_post( $custom_text ) . '</p>';
        }

        if ( $show_badge ) {
            echo '<p style="text-align:center;margin-top:14px;">'
                . '<a href="https://afficashpay.com/loginaura" target="_blank" rel="noopener" '
                . 'style="display:inline-block;font-family:sans-serif;font-size:11px;font-weight:700;'
                . 'color:#F5B82E;text-decoration:none;letter-spacing:0.04em;'
                . 'text-shadow:0 1px 4px rgba(0,0,0,0.8);padding:4px 10px;'
                . 'background:rgba(0,0,0,0.35);border-radius:20px;border:1px solid rgba(245,184,46,0.25);">'
                . '⚡ Powered by LoginAura'
                . '</a></p>';
        }
    }

    // ── Hide / replace login errors ──
    public function maybe_hide_errors( string $error ): string {
        if ( loginaura()->get( 'hide_login_errors' ) ) {
            return '<strong>Error:</strong> ' . esc_html( loginaura()->get( 'generic_error_message', 'Incorrect credentials. Please try again.' ) );
        }
        return $error;
    }

    // ── Helper: hex to rgba ──
    private function hex_to_rgba( string $hex, float $alpha ): string {
        $hex = ltrim( $hex, '#' );
        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if ( strlen( $hex ) !== 6 ) return "rgba(0,0,0,{$alpha})";
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        return "rgba({$r},{$g},{$b},{$alpha})";
    }
}
