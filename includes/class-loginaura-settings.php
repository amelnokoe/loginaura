<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Settings
 * Central store for all plugin settings, their defaults, the theme presets and the value sanitisers.
 */
class LoginAura_Settings {

    /** Bump when a release needs to change saved settings. */
    const DB_VERSION = '1.3.0';
    const DB_OPTION  = 'loginaura_db_version';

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
        $this->settings = wp_parse_args( is_array( $saved ) ? $saved : [], self::defaults() );
    }

    // ── Keys that a theme preset fills in ──
    public static function preset_keys(): array {
        return [
            'bg_type', 'bg_color', 'card_bg_color', 'card_border_color', 'card_shadow',
            'accent_color', 'button_text_color', 'label_color', 'input_bg_color',
            'input_border_color', 'input_text_color', 'link_color', 'link_hover_color',
            'show_grid', 'show_glow', 'show_shimmer_line', 'show_badge',
        ];
    }

    // ── All defaults (a fresh install gets the Aura theme) ──
    public static function defaults(): array {
        return array_merge(
            [
                // Theme
                'theme'                    => 'aura',        // aura | dark | minimal | custom

                // Branding
                'logo_url'                 => '',
                'logo_width'               => 180,
                'logo_height'              => 52,
                'logo_link_url'            => home_url(),
                'logo_link_title'          => get_bloginfo( 'name' ),

                // Page
                'page_title'               => get_bloginfo( 'name' ) . ' — Log in',
                'tagline'                  => '',
                'bg_image_url'             => '',
                'bg_gradient_from'         => '#f8fafc',
                'bg_gradient_to'           => '#eef2ff',
                'bg_gradient_angle'        => 135,

                // Card
                'card_border_radius'       => 16,
                'card_width'               => 400,

                // Button
                'button_radius'            => 12,
                'button_label'             => '',            // empty = the WordPress wording

                // Effects
                'badge_text'               => '',

                // Form options
                'show_lost_password'       => true,
                'show_back_to_site'        => true,
                'show_remember_me'         => true,
                'show_register_link'       => true,
                'custom_footer_text'       => '',
                'hide_wp_logo'             => true,

                // Custom CSS
                'custom_css'               => '',

                // Redirects (per-role keys are redirect_role_<role>)
                'redirect_after_login'     => '',
                'redirect_after_logout'    => '',

                // Security display
                'hide_login_errors'        => false,
                'generic_error_message'    => 'The details you entered are not right. Please try again.',

                // Magic link
                'magic_link_enabled'       => false,
                'magic_link_label'         => 'Email me a login link',

                // Rate limiting
                'rate_limit_enabled'       => false,
                'rate_limit_attempts'      => 5,
                'rate_limit_window'        => 15,
                'rate_limit_lockout'       => 30,
                'rate_limit_alert_email'   => false,
                'trusted_proxy_header'     => '',            // '' = use the connection address only

                // Aura bridges (each loads only when that plugin is active)
                'bridge_booking_aura'      => true,

                // Misc
                'remove_on_uninstall'      => false,
                'loginaura_badge'          => false,         // "Login Aura" credit link on the login page: opt-in
            ],
            self::theme_preset( 'aura' )
        );
    }

    // ── Getter ──
    public function get( string $key, $fallback = null ) {
        $all = $this->all();
        return $all[ $key ] ?? $fallback;
    }

    // ── Get all ──
    public function all(): array {
        // The settings screen's preview shows the unsaved draft (administrators only; see LoginAura_Preview).
        $draft = LoginAura_Preview::draft();
        return null !== $draft ? wp_parse_args( $draft, self::defaults() ) : $this->settings;
    }

    // ── Save ──
    public function save( array $new ): bool {
        $merged         = wp_parse_args( $new, self::defaults() );
        $this->settings = $merged;
        return update_option( LOGINAURA_SETTINGS, $merged );
    }

    /**
     * Theme presets. Choosing one in the settings screen or the Customizer fills these values in;
     * what is saved is always what the login page shows.
     */
    public static function theme_preset( string $theme ): array {
        $presets = [
            // Eventry Aura's calm look: white card on slate, indigo accent.
            'aura' => [
                'bg_type'            => 'color',
                'bg_color'           => '#f8fafc',
                'card_bg_color'      => '#ffffff',
                'card_border_color'  => '#e2e8f0',
                'card_shadow'        => true,
                'accent_color'       => '#4f46e5',
                'button_text_color'  => '#ffffff',
                'label_color'        => '#334155',
                'input_bg_color'     => '#ffffff',
                'input_border_color' => '#8391a6',
                'input_text_color'   => '#0f172a',
                'link_color'         => '#475569',
                'link_hover_color'   => '#4f46e5',
                'show_grid'          => false,
                'show_glow'          => false,
                'show_shimmer_line'  => false,
                'show_badge'         => false,
            ],
            'dark' => [
                'bg_type'            => 'color',
                'bg_color'           => '#0f172a',
                'card_bg_color'      => '#1e293b',
                'card_border_color'  => '#334155',
                'card_shadow'        => true,
                'accent_color'       => '#818cf8',
                'button_text_color'  => '#0f172a',
                'label_color'        => '#cbd5e1',
                'input_bg_color'     => '#0f172a',
                'input_border_color' => '#64748b',
                'input_text_color'   => '#f8fafc',
                'link_color'         => '#cbd5e1',
                'link_hover_color'   => '#a5b4fc',
                'show_grid'          => false,
                'show_glow'          => false,
                'show_shimmer_line'  => false,
                'show_badge'         => false,
            ],
            'minimal' => [
                'bg_type'            => 'color',
                'bg_color'           => '#ffffff',
                'card_bg_color'      => '#ffffff',
                'card_border_color'  => 'transparent',
                'card_shadow'        => false,
                'accent_color'       => '#0f172a',
                'button_text_color'  => '#ffffff',
                'label_color'        => '#334155',
                'input_bg_color'     => '#ffffff',
                'input_border_color' => '#8391a6',
                'input_text_color'   => '#0f172a',
                'link_color'         => '#475569',
                'link_hover_color'   => '#0f172a',
                'show_grid'          => false,
                'show_glow'          => false,
                'show_shimmer_line'  => false,
                'show_badge'         => false,
            ],
            // The presets of versions 1.1 and 1.2, exactly as they were applied then. Used only to keep
            // an existing site looking the same after the upgrade.
            'classic-dark' => [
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
            'classic-light' => [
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
            'classic-minimal' => [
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
        if ( isset( $presets[ $theme ] ) ) {
            return $presets[ $theme ];
        }
        $extra = self::extra_themes();
        return isset( $extra[ $theme ] ) ? array_merge( $presets['aura'], $extra[ $theme ]['preset'] ) : $presets['aura'];
    }

    /**
     * Themes added by add-ons through the `loginaura_themes` filter: slug => [ 'label', 'desc', 'preset' => settings ].
     * Only preset values for known look settings are kept.
     *
     * @return array<string,array{label:string,desc:string,preset:array<string,mixed>}>
     */
    public static function extra_themes(): array {
        if ( ! function_exists( 'apply_filters' ) ) {
            return [];
        }
        $allowed = array_flip( array_merge( self::preset_keys(), [ 'bg_gradient_from', 'bg_gradient_to', 'bg_gradient_angle', 'card_border_radius', 'button_radius' ] ) );
        $out     = [];
        foreach ( (array) apply_filters( 'loginaura_themes', [] ) as $slug => $theme ) {
            $slug = sanitize_key( (string) $slug );
            if ( '' === $slug || in_array( $slug, [ 'aura', 'dark', 'minimal', 'custom' ], true ) || empty( $theme['preset'] ) || ! is_array( $theme['preset'] ) ) {
                continue;
            }
            $out[ $slug ] = [
                'label'  => (string) ( $theme['label'] ?? $slug ),
                'desc'   => (string) ( $theme['desc'] ?? '' ),
                'preset' => array_intersect_key( $theme['preset'], $allowed ),
            ];
        }
        return $out;
    }

    /** Presets offered in the settings screen and the Customizer, for the JavaScript that fills the fields in. */
    public static function offered_presets(): array {
        $out = [];
        foreach ( array_merge( [ 'aura', 'dark', 'minimal' ], array_keys( self::extra_themes() ) ) as $theme ) {
            $out[ $theme ] = self::theme_preset( $theme );
        }
        return $out;
    }

    // ═══════════ Setup guide ═══════════

    public const ONBOARD_OPTION = 'loginaura_onboarding'; // 'pending' | 'done' | 'skipped'

    /** The accent a theme should use for a colour the owner picked: lighter on the dark theme so it stays readable. */
    public static function accent_for_theme( string $theme, string $hex ): string {
        $rgb = self::to_rgb( $hex );
        if ( null === $rgb ) {
            return $hex;
        }
        if ( 'dark' === $theme && self::is_dark( $hex ) ) {
            $rgb = array_map( static fn( $c ) => (int) round( $c + ( 255 - $c ) * 0.45 ), $rgb );
        }
        return sprintf( '#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2] );
    }

    /**
     * What the setup guide changes. Takes the current settings and the guide's answers and returns the full new set,
     * leaving every field the guide does not own as it was. The caller still runs the result through the normal sanitiser.
     *
     * @param array<string,mixed> $current Current settings.
     * @param array<string,mixed> $in      Guide answers: theme, accent_color, logo_url, tagline, hide_login_errors, rate_limit_enabled, magic_link_enabled.
     * @return array<string,mixed>
     */
    public static function apply_guide( array $current, array $in ): array {
        $theme = isset( $in['theme'] ) ? (string) $in['theme'] : '';
        $new   = $current;
        if ( in_array( $theme, [ 'aura', 'dark', 'minimal' ], true ) ) {
            $new = array_merge( $new, self::theme_preset( $theme ) );
            $new['theme'] = $theme;
        } else {
            $theme = (string) ( $current['theme'] ?? 'aura' );
        }
        $accent = isset( $in['accent_color'] ) ? sanitize_hex_color( (string) $in['accent_color'] ) : '';
        if ( $accent ) {
            $accent = self::accent_for_theme( $theme, $accent );
            $new['accent_color']      = $accent;
            $new['link_color']        = $accent;
            $new['button_text_color'] = self::is_dark( $accent ) ? '#ffffff' : '#0f172a';
        }
        foreach ( [ 'logo_url', 'tagline' ] as $k ) {
            if ( isset( $in[ $k ] ) ) {
                $new[ $k ] = (string) $in[ $k ];
            }
        }
        foreach ( [ 'hide_login_errors', 'rate_limit_enabled', 'magic_link_enabled' ] as $k ) {
            if ( isset( $in[ $k ] ) ) {
                $new[ $k ] = ! empty( $in[ $k ] ) && '0' !== $in[ $k ];
            }
        }
        return $new;
    }

    // ═══════════ Sanitisers ═══════════

    /**
     * A CSS colour: hex, rgb()/rgba()/hsl()/hsla(), or a plain colour word. Anything else returns the fallback.
     * Nothing that could close a rule or start a new one gets through.
     */
    public static function css_color( $value, string $fallback = '' ): string {
        $value = strtolower( trim( (string) $value ) );
        if ( preg_match( '/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $value ) ) {
            return $value;
        }
        if ( preg_match( '/^(rgb|rgba|hsl|hsla)\(\s*[0-9.%\s,\/-]+\)$/', $value ) ) {
            return $value;
        }
        if ( preg_match( '/^[a-z]{3,20}$/', $value ) ) { // transparent, white, rebeccapurple ...
            return $value;
        }
        return $fallback;
    }

    /** Text that is safe inside a quoted CSS string. */
    public static function css_string( $value ): string {
        $value = wp_strip_all_tags( (string) $value );
        $value = preg_replace( '/[\r\n\t]+/', ' ', $value );
        return preg_replace_callback(
            '/[\\\\\'"<>&]/',
            static function ( array $m ): string {
                return '\\' . dechex( ord( $m[0] ) ) . ' ';
            },
            (string) $value
        );
    }

    /** Whole number kept between $min and $max. */
    public static function clamp_int( $value, int $min, int $max ): int {
        return max( $min, min( $max, (int) $value ) );
    }

    /** True when a colour is dark enough that light text should sit on it. */
    public static function is_dark( string $color ): bool {
        $rgb = self::to_rgb( $color );
        if ( null === $rgb ) {
            return false;
        }
        return ( 0.299 * $rgb[0] + 0.587 * $rgb[1] + 0.114 * $rgb[2] ) < 140;
    }

    /** [r,g,b] for a hex or rgb()/rgba() colour, or null. */
    public static function to_rgb( string $color ): ?array {
        $color = strtolower( trim( $color ) );
        if ( preg_match( '/^#([0-9a-f]{3})$/', $color, $m ) ) {
            $h = $m[1];
            return [ hexdec( $h[0] . $h[0] ), hexdec( $h[1] . $h[1] ), hexdec( $h[2] . $h[2] ) ];
        }
        if ( preg_match( '/^#([0-9a-f]{6})([0-9a-f]{2})?$/', $color, $m ) ) {
            return [ hexdec( substr( $m[1], 0, 2 ) ), hexdec( substr( $m[1], 2, 2 ) ), hexdec( substr( $m[1], 4, 2 ) ) ];
        }
        if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/', $color, $m ) ) {
            return [ min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) ];
        }
        return null;
    }

    // ═══════════ Upgrades ═══════════

    /**
     * Bring saved settings up to date once per release. Runs on plugins_loaded; cheap when there is nothing to do.
     * Existing sites keep the look they have today.
     */
    public static function maybe_migrate(): void {
        $from = (string) get_option( self::DB_OPTION, '0' );
        if ( version_compare( $from, self::DB_VERSION, '>=' ) ) {
            return;
        }
        $saved = get_option( LOGINAURA_SETTINGS, null );
        if ( is_array( $saved ) ) {
            $saved = self::migrate_settings( $saved, $from );
            update_option( LOGINAURA_SETTINGS, $saved );
        }
        update_option( self::DB_OPTION, self::DB_VERSION );
    }

    /**
     * Pure part of the upgrade: takes the saved settings and the version they came from, returns the new ones.
     */
    public static function migrate_settings( array $s, string $from ): array {
        if ( version_compare( $from, '1.3.0', '<' ) ) {
            // Before 1.3 the theme presets overrode the saved colours when the page was drawn.
            // Write what the visitor saw into the settings, so the look stays the same.
            $theme = $s['theme'] ?? 'dark';
            if ( 'dark' === $theme ) {
                $s = array_merge( $s, self::theme_preset( 'classic-dark' ) );
            } elseif ( 'light' === $theme ) {
                $s = array_merge( $s, self::theme_preset( 'classic-light' ) );
                $s['theme'] = 'custom';
            } elseif ( 'minimal' === $theme ) {
                $s = array_merge( $s, self::theme_preset( 'classic-minimal' ) );
            }
            // These two were never applied before; do not start changing the page now.
            if ( 'Sign In' === ( $s['button_label'] ?? '' ) ) {
                $s['button_label'] = '';
            }
            // The credit link was on by default. WordPress.org wants it opt-in.
            $s['loginaura_badge'] = false;
            // Role redirects move to one key per role.
            $legacy = [
                'redirect_admin_role'      => 'administrator',
                'redirect_editor_role'     => 'editor',
                'redirect_author_role'     => 'author',
                'redirect_subscriber_role' => 'subscriber',
            ];
            foreach ( $legacy as $old => $role ) {
                if ( ! empty( $s[ $old ] ) && empty( $s[ 'redirect_role_' . $role ] ) ) {
                    $s[ 'redirect_role_' . $role ] = $s[ $old ];
                }
                unset( $s[ $old ] );
            }
            // Keep limits inside safe bounds.
            $s['rate_limit_attempts'] = self::clamp_int( $s['rate_limit_attempts'] ?? 5, 2, 20 );
            $s['rate_limit_window']   = self::clamp_int( $s['rate_limit_window'] ?? 15, 5, 60 );
            $s['rate_limit_lockout']  = self::clamp_int( $s['rate_limit_lockout'] ?? 30, 5, 1440 );
            // Colours that are not valid CSS are dropped back to the Aura defaults.
            foreach ( [ 'card_border_color', 'input_border_color' ] as $k ) {
                if ( isset( $s[ $k ] ) ) {
                    $s[ $k ] = self::css_color( $s[ $k ], 'transparent' );
                }
            }
        }
        return $s;
    }
}

// ── Global helper ──
function loginaura(): LoginAura_Settings {
    return LoginAura_Settings::instance();
}
