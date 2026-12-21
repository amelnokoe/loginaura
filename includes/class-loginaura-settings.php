<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Settings
 * Central store for all plugin settings with defaults.
 */
class LoginAura_Settings {

    private static $instance = null;
    private array $settings   = [];

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $saved          = get_option( LOGINAURA_SETTINGS, [] );
        $this->settings = wp_parse_args( $saved, self::defaults() );
    }

    // ── All defaults ──
    public static function defaults(): array {
        return [
            // Theme
            'theme'                  => 'dark',        // dark | light | minimal | custom

            // Branding
            'logo_url'               => '',
            'logo_width'             => 180,
            'logo_height'            => 52,
            'logo_link_url'          => home_url(),
            'logo_link_title'        => get_bloginfo( 'name' ),

            // Page
            'page_title'             => get_bloginfo( 'name' ) . ' — Login',
            'tagline'                => '',
            'bg_type'                => 'color',       // color | image | gradient
            'bg_color'               => '#040911',
            'bg_image_url'           => '',
            'bg_gradient_from'       => '#040911',
            'bg_gradient_to'         => '#0a1520',
            'bg_gradient_angle'      => 135,

            // Card
            'card_bg_color'          => '#0A1520',
            'card_border_color'      => 'rgba(0,230,118,0.12)',
            'card_border_radius'     => 18,
            'card_shadow'            => true,
            'card_width'             => 380,

            // Accent / Button
            'accent_color'           => '#00E676',
            'button_text_color'      => '#040911',
            'button_radius'          => 10,
            'button_label'           => 'Sign In',

            // Typography
            'label_color'            => '#4A7060',
            'input_bg_color'         => '#060D18',
            'input_border_color'     => 'rgba(255,255,255,0.08)',
            'input_text_color'       => '#ffffff',
            'link_color'             => '#4A7060',
            'link_hover_color'       => '#00E676',

            // Grid / effects
            'show_grid'              => true,
            'show_glow'              => true,
            'show_shimmer_line'      => true,
            'show_badge'             => true,
            'badge_text'             => '⚡ Admin Portal',

            // Form options
            'show_lost_password'     => true,
            'show_back_to_site'      => true,
            'show_remember_me'       => true,
            'show_register_link'     => true,
            'custom_footer_text'     => '',
            'hide_wp_logo'           => true,

            // Custom CSS
            'custom_css'             => '',

            // Redirects
            'redirect_after_login'   => '',            // URL or empty (default WP)
            'redirect_admin_role'    => '',            // admin redirect
            'redirect_editor_role'   => '',
            'redirect_author_role'   => '',
            'redirect_subscriber_role' => '',
            'redirect_after_logout'  => '',

            // Security display
            'hide_login_errors'      => false,         // "invalid username or password" → generic msg
            'generic_error_message'  => 'Incorrect credentials. Please try again.',

            // Misc
            'remove_on_uninstall'    => false,
            'loginaura_badge'       => true,          // show "Powered by LoginAura" footer link

            // ── v1.2: Magic Link ──
            'magic_link_enabled'     => false,
            'magic_link_label'       => '✉️ Email me a login link',

            // ── v1.2: Rate Limiting ──
            'rate_limit_enabled'     => false,
            'rate_limit_attempts'    => 5,            // max attempts before lockout
            'rate_limit_window'      => 15,           // minutes to track attempts
            'rate_limit_lockout'     => 30,           // minutes to lock the IP
            'rate_limit_alert_email' => false,        // email admin on lockout
        ];
    }

    // ── Getter ──
    public function get( string $key, $fallback = null ) {
        return $this->settings[ $key ] ?? $fallback;
    }

    // ── Get all ──
    public function all(): array {
        return $this->settings;
    }

    // ── Save ──
    public function save( array $new ): bool {
        $merged         = wp_parse_args( $new, self::defaults() );
        $this->settings = $merged;
        return update_option( LOGINAURA_SETTINGS, $merged );
    }

    // ── Helper: current theme preset config ──
    public function theme_preset( string $theme ): array {
        $presets = [
            'dark' => [
                'bg_color'          => '#040911',
                'card_bg_color'     => '#0A1520',
                'card_border_color' => 'rgba(0,230,118,0.12)',
                'accent_color'      => '#00E676',
                'button_text_color' => '#040911',
                'label_color'       => '#4A7060',
                'input_bg_color'    => '#060D18',
                'input_text_color'  => '#ffffff',
                'link_color'        => '#4A7060',
                'link_hover_color'  => '#00E676',
                'show_grid'         => true,
                'show_glow'         => true,
            ],
            'light' => [
                'bg_color'          => '#f4f6f9',
                'card_bg_color'     => '#ffffff',
                'card_border_color' => 'rgba(0,0,0,0.08)',
                'accent_color'      => '#2563eb',
                'button_text_color' => '#ffffff',
                'label_color'       => '#64748b',
                'input_bg_color'    => '#f8fafc',
                'input_text_color'  => '#0f172a',
                'link_color'        => '#64748b',
                'link_hover_color'  => '#2563eb',
                'show_grid'         => false,
                'show_glow'         => false,
            ],
            'minimal' => [
                'bg_color'          => '#ffffff',
                'card_bg_color'     => '#ffffff',
                'card_border_color' => 'transparent',
                'accent_color'      => '#111827',
                'button_text_color' => '#ffffff',
                'label_color'       => '#9ca3af',
                'input_bg_color'    => '#f9fafb',
                'input_text_color'  => '#111827',
                'link_color'        => '#9ca3af',
                'link_hover_color'  => '#111827',
                'show_grid'         => false,
                'show_glow'         => false,
                'show_shimmer_line' => false,
                'show_badge'        => false,
                'card_shadow'       => false,
            ],
        ];
        return $presets[ $theme ] ?? $presets['dark'];
    }
}

// ── Global helper ──
function loginaura(): LoginAura_Settings {
    return LoginAura_Settings::instance();
}
