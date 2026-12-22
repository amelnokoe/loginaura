<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Admin
 * The settings screen and its save and reset requests.
 */
class LoginAura_Admin {

    const SCREEN = 'toplevel_page_loginaura';

    private static $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->hooks();
        }
        return self::$instance;
    }

    private function hooks(): void {
        add_action( 'admin_menu',            [ $this, 'menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
        add_action( 'wp_ajax_loginaura_save',  [ $this, 'ajax_save' ] );
        add_action( 'wp_ajax_loginaura_reset', [ $this, 'ajax_reset' ] );
        add_action( 'wp_ajax_loginaura_guide', [ $this, 'ajax_guide' ] );
        add_action( 'wp_ajax_loginaura_draft', [ $this, 'ajax_draft' ] );
        add_action( 'admin_init',            [ $this, 'maybe_open_guide' ] );
        add_filter( 'plugin_action_links_' . plugin_basename( LOGINAURA_FILE ), [ $this, 'plugin_links' ] );
        add_filter( 'admin_body_class',      [ $this, 'admin_body_class' ] );
    }

    private function is_our_screen(): bool {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        return $screen && ( self::SCREEN === $screen->id || self::SCREEN === $screen->base );
    }

    public function admin_body_class( $classes ) {
        return $this->is_our_screen() ? $classes . ' loginaura-screen' : $classes;
    }

    public function menu(): void {
        $icon = $this->menu_icon();
        add_menu_page(
            self::screen_name(),
            self::screen_name(),
            'manage_options',
            LOGINAURA_SLUG,
            [ $this, 'page' ],
            $icon,
            58
        );
    }

    /** The name shown in the menu and at the top of the screen. An add-on may change it (white label). */
    public static function screen_name(): string {
        $name = trim( (string) apply_filters( 'loginaura_admin_name', __( 'Login Aura', 'loginaura' ) ) );
        return '' !== $name ? $name : __( 'Login Aura', 'loginaura' );
    }

    /**
     * The sidebar icon, from assets/menu-icon.svg. WordPress 7.2 and later draw it from the icon registry (so it follows the menu
     * colours); older versions get the same SVG inline, painted in the default menu grey.
     */
    public function menu_icon(): string {
        static $name = null;
        if ( null !== $name ) {
            return $name;
        }
        $file = LOGINAURA_DIR . 'assets/menu-icon.svg';
        $svg  = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
        if ( '' === $svg ) {
            return 'dashicons-admin-generic';
        }
        if ( function_exists( 'wp_is_valid_icon_name' ) ) {
            wp_register_icon_collection( 'loginaura', [ 'label' => 'Login Aura', 'public' => false ] );
            wp_register_icon( 'loginaura/menu', [ 'label' => 'Login Aura', 'content' => $svg ] );
            $name = 'loginaura/menu';
            return $name;
        }
        $name = 'data:image/svg+xml;base64,' . base64_encode( str_replace( 'currentColor', '#a7aaad', $svg ) );
        return $name;
    }

    public function enqueue( string $hook ): void {
        if ( self::SCREEN !== $hook ) {
            return;
        }
        wp_enqueue_style( 'loginaura-admin', LOGINAURA_URL . 'assets/css/admin.css', [], LOGINAURA_VERSION );
        // Light or dark is decided in the head, before the page paints, so it never flashes the wrong one.
        wp_register_script( 'loginaura-theme', false, [], LOGINAURA_VERSION, false );
        wp_enqueue_script( 'loginaura-theme' );
        wp_add_inline_script( 'loginaura-theme', self::theme_script() );
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_media();
        $guide  = self::is_guide();
        $handle = $guide ? 'loginaura-guide' : 'loginaura-admin';
        wp_enqueue_script( $handle, LOGINAURA_URL . 'assets/js/' . ( $guide ? 'onboarding.js' : 'admin.js' ), [ 'jquery', 'wp-color-picker' ], LOGINAURA_VERSION, true );
        wp_localize_script( $handle, 'LoginAura', [
            'settings_url' => admin_url( 'admin.php?page=' . LOGINAURA_SLUG ),
            'default_button' => __( 'Log In', 'loginaura' ),
            'default_magic'  => __( 'Email me a login link', 'loginaura' ),
            'login_url'    => wp_login_url(),
            'step_of'      => __( 'Step %1$d of %2$d', 'loginaura' ),
            'next'         => __( 'Continue', 'loginaura' ),
            'finish'       => __( 'Finish', 'loginaura' ),
            'default_tagline' => __( 'Sign in to your account', 'loginaura' ),
            'nonce'      => wp_create_nonce( 'loginaura_nonce' ),
            'ajaxurl'    => admin_url( 'admin-ajax.php' ),
            'presets'    => LoginAura_Settings::offered_presets(),
            'saved_text' => __( 'Settings saved.', 'loginaura' ),
            'error_text' => __( 'Something went wrong. Please try again.', 'loginaura' ),
            'reset_ask'  => __( 'Reset all Login Aura settings to the defaults? This cannot be undone.', 'loginaura' ),
            'logo_none'  => __( 'No logo yet', 'loginaura' ),
            'pick_logo'  => __( 'Choose a logo', 'loginaura' ),
            'pick_image' => __( 'Choose an image', 'loginaura' ),
            'use_image'  => __( 'Use this image', 'loginaura' ),
        ] );
    }

    /**
     * Follows the device. The switch overrides it only while the device setting stays as it was (kept in localStorage).
     * Sets data-loginaura-theme on <html>; the CSS does the rest.
     */
    public static function theme_script(): string {
        return "(function(){var k='loginaura-theme',q=window.matchMedia('(prefers-color-scheme: dark)'),r=document.documentElement;"
            . "function sys(){return q.matches?'dark':'light'}"
            . "function saved(){try{var v=(localStorage.getItem(k)||'').split('@');return v[1]===sys()?v[0]:null}catch(e){return null}}"
            . "function paint(t){r.setAttribute('data-loginaura-theme',t||saved()||sys())}"
            . "paint();if(q.addEventListener){q.addEventListener('change',function(){paint()})}"
            . "document.addEventListener('click',function(e){if(!e.target.closest||!e.target.closest('[data-theme-toggle]')){return}"
            . "var t='dark'===r.getAttribute('data-loginaura-theme')?'light':'dark';try{if(t===sys()){localStorage.removeItem(k)}else{localStorage.setItem(k,t+'@'+sys())}}catch(x){}paint(t)})})();";
    }

    // ── Setup guide ──
    public static function is_guide(): bool {
        return isset( $_GET['guide'] ) && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification -- only chooses which screen to draw.
    }

    /** Installed plugins that say they need Login Aura, active or not. */
    public static function installed_addons(): array {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        return array_filter( get_plugins(), static function ( $plugin ): bool {
            return in_array( 'loginaura', array_map( 'trim', explode( ',', (string) ( $plugin['RequiresPlugins'] ?? '' ) ) ), true );
        } );
    }

    public static function guide_url(): string {
        return admin_url( 'admin.php?page=' . LOGINAURA_SLUG . '&guide=1' );
    }

    /** After a fresh activation, open the guide once. Never on upgrades, bulk or network activation, or while saving. */
    public function maybe_open_guide(): void {
        if ( ! get_option( 'loginaura_guide_redirect' ) ) {
            return;
        }
        delete_option( 'loginaura_guide_redirect' );
        if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            return;
        }
        wp_safe_redirect( self::guide_url() );
        exit;
    }

    /** Save the guide's answers ('save'), or note that it was skipped ('skip'). */
    public function ajax_guide(): void {
        check_ajax_referer( 'loginaura_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'You do not have permission to do that.', 'loginaura' ) ], 403 );
        }
        $mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'save';
        if ( 'skip' === $mode ) {
            if ( 'pending' === get_option( LoginAura_Settings::ONBOARD_OPTION ) ) {
                update_option( LoginAura_Settings::ONBOARD_OPTION, 'skipped', false );
            }
            wp_send_json_success();
        }

        $raw = isset( $_POST['answers'] ) && is_array( $_POST['answers'] ) ? wp_unslash( $_POST['answers'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned by sanitize() below.
        $in  = [];
        foreach ( $raw as $key => $value ) {
            if ( is_scalar( $value ) ) {
                $in[ sanitize_key( (string) $key ) ] = (string) $value;
            }
        }
        $merged = LoginAura_Settings::apply_guide( loginaura()->all(), $in );
        $flat   = [];
        foreach ( $merged as $key => $value ) {
            if ( is_bool( $value ) ) {
                $value = $value ? '1' : '0';
            }
            if ( is_scalar( $value ) ) {
                $flat[ $key ] = (string) $value;
            }
        }
        loginaura()->save( self::sanitize( $flat ) );
        update_option( LoginAura_Settings::ONBOARD_OPTION, 'done', false );
        wp_send_json_success( [ 'message' => __( 'Your login page is ready.', 'loginaura' ) ] );
    }

    // ── Save ──
    public function ajax_save(): void {
        check_ajax_referer( 'loginaura_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'You do not have permission to do that.', 'loginaura' ) ], 403 );
        }

        $data = $this->posted_settings();

        loginaura()->save( self::sanitize( $data ) );
        wp_send_json_success( [ 'message' => __( 'Settings saved.', 'loginaura' ) ] );
    }

    /** The settings the screen posted, as plain strings (they are cleaned by sanitize()). */
    private function posted_settings(): array {
        $raw  = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : []; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- nonce checked by the caller; every key is cleaned in sanitize().
        $data = [];
        foreach ( $raw as $key => $value ) {
            if ( is_scalar( $value ) ) {
                $data[ sanitize_key( (string) $key ) ] = (string) $value;
            }
        }
        return $data;
    }

    /** Keep the settings as they are being edited as a short-lived draft, and say where to see them. Nothing real is changed. */
    public function ajax_draft(): void {
        check_ajax_referer( 'loginaura_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'You do not have permission to do that.', 'loginaura' ) ], 403 );
        }
        $draft = wp_parse_args( self::sanitize( $this->posted_settings() ), LoginAura_Settings::defaults() );
        wp_send_json_success( [ 'url' => LoginAura_Preview::store( get_current_user_id(), $draft ) ] );
    }

    public function ajax_reset(): void {
        check_ajax_referer( 'loginaura_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'You do not have permission to do that.', 'loginaura' ) ], 403 );
        }
        loginaura()->save( LoginAura_Settings::defaults() );
        wp_send_json_success( [ 'message' => __( 'Settings reset to the defaults.', 'loginaura' ) ] );
    }

    /**
     * Clean a full set of submitted settings. Anything not listed is dropped; every value is checked for its type.
     *
     * @param array<string,string> $data Raw values by key.
     * @return array<string,mixed>
     */
    public static function sanitize( array $data ): array {
        $d     = LoginAura_Settings::defaults();
        $clean = [];

        $text_keys = [ 'bg_type', 'logo_link_title', 'page_title', 'tagline', 'button_label', 'badge_text',
                       'generic_error_message', 'magic_link_label' ];
        $url_keys  = [ 'logo_link_url', 'bg_image_url', 'redirect_after_login', 'redirect_after_logout' ];
        $hex_keys  = [ 'bg_color', 'bg_gradient_from', 'bg_gradient_to', 'card_bg_color', 'accent_color',
                       'button_text_color', 'label_color', 'input_bg_color', 'input_text_color', 'link_color', 'link_hover_color' ];
        $css_keys  = [ 'card_border_color', 'input_border_color' ];
        $bool_keys = [ 'card_shadow', 'show_shimmer_line', 'show_grid', 'show_glow', 'show_badge', 'show_lost_password',
                       'show_back_to_site', 'show_remember_me', 'show_register_link', 'hide_login_errors',
                       'remove_on_uninstall', 'loginaura_badge', 'hide_wp_logo', 'magic_link_enabled',
                       'rate_limit_enabled', 'rate_limit_alert_email' ];
        $int_keys  = [ 'logo_width' => [ 40, 400 ], 'logo_height' => [ 20, 200 ], 'card_border_radius' => [ 0, 40 ],
                       'card_width' => [ 280, 600 ], 'button_radius' => [ 0, 50 ], 'bg_gradient_angle' => [ 0, 360 ],
                       'rate_limit_attempts' => [ 2, 20 ], 'rate_limit_window' => [ 5, 60 ], 'rate_limit_lockout' => [ 5, 1440 ] ];

        $theme          = sanitize_key( $data['theme'] ?? $d['theme'] );
        $themes         = array_merge( [ 'aura', 'dark', 'minimal', 'custom' ], array_keys( LoginAura_Settings::extra_themes() ) );
        $clean['theme'] = in_array( $theme, $themes, true ) ? $theme : 'custom';

        $bg_type          = sanitize_key( $data['bg_type'] ?? $d['bg_type'] );
        $clean['bg_type'] = in_array( $bg_type, [ 'color', 'gradient', 'image' ], true ) ? $bg_type : 'color';

        foreach ( $text_keys as $k ) {
            if ( 'bg_type' === $k ) { continue; }
            $clean[ $k ] = sanitize_text_field( $data[ $k ] ?? $d[ $k ] );
        }
        foreach ( $url_keys as $k ) {
            $clean[ $k ] = esc_url_raw( $data[ $k ] ?? '' );
        }
        foreach ( $hex_keys as $k ) {
            $clean[ $k ] = sanitize_hex_color( $data[ $k ] ?? '' ) ?: $d[ $k ];
        }
        foreach ( $css_keys as $k ) {
            $clean[ $k ] = LoginAura_Settings::css_color( $data[ $k ] ?? '', (string) $d[ $k ] );
        }
        foreach ( $bool_keys as $k ) {
            $clean[ $k ] = ! empty( $data[ $k ] ) && '0' !== $data[ $k ];
        }
        foreach ( $int_keys as $k => $range ) {
            $clean[ $k ] = LoginAura_Settings::clamp_int( $data[ $k ] ?? $d[ $k ], $range[0], $range[1] );
        }

        // A bridge switch is only on screen while its plugin is active; keep the saved choice otherwise.
        $clean['bridge_booking_aura'] = isset( $data['bridge_booking_aura'] )
            ? ! empty( $data['bridge_booking_aura'] ) && '0' !== $data['bridge_booking_aura']
            : (bool) loginaura()->get( 'bridge_booking_aura', true );

        $header = (string) ( $data['trusted_proxy_header'] ?? '' );
        $clean['trusted_proxy_header'] = isset( LoginAura_Rate_Limit::PROXY_HEADERS[ $header ] ) ? $header : '';

        // One redirect per role that exists on this site.
        foreach ( array_keys( wp_roles()->get_names() ) as $role ) {
            $key = 'redirect_role_' . $role;
            if ( ! empty( $data[ $key ] ) ) {
                $clean[ $key ] = esc_url_raw( $data[ $key ] );
            }
        }

        $clean['logo_url']           = esc_url_raw( $data['logo_url'] ?? '' );
        $clean['custom_footer_text'] = wp_kses_post( $data['custom_footer_text'] ?? '' );
        $clean['custom_css']         = wp_strip_all_tags( $data['custom_css'] ?? '' );

        return $clean;
    }

    public function plugin_links( $links ): array {
        $links   = is_array( $links ) ? $links : [];
        $links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=' . LOGINAURA_SLUG ) ) . '">' . esc_html__( 'Settings', 'loginaura' ) . '</a>';
        return $links;
    }

    public function page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        require LOGINAURA_DIR . ( self::is_guide() ? 'templates/onboarding.php' : 'templates/admin-page.php' );
    }

    // ── One switch row, used by the template ──
    public function toggle( string $key, string $label, string $desc, array $s ): void {
        $on = ! empty( $s[ $key ] );
        ?>
        <div class="lc-toggle-row">
            <div class="lc-toggle-info">
                <span class="lc-toggle-label" id="lc-label-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></span>
                <?php if ( $desc ) : ?><span class="lc-toggle-desc"><?php echo esc_html( $desc ); ?></span><?php endif; ?>
            </div>
            <button type="button" role="switch" class="lc-toggle-switch<?php echo $on ? ' on' : ''; ?>"
                aria-checked="<?php echo $on ? 'true' : 'false'; ?>" aria-labelledby="lc-label-<?php echo esc_attr( $key ); ?>"
                data-key="<?php echo esc_attr( $key ); ?>">
                <input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo $on ? '1' : '0'; ?>">
            </button>
        </div>
        <?php
    }
}
