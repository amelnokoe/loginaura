<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Admin
 * Registers the WP admin settings page.
 */
class LoginAura_Admin {

    private static $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->hooks();
        }
        return self::$instance;
    }

    private function hooks(): void {
        add_action( 'admin_menu',             [ $this, 'menu' ] );
        add_action( 'admin_enqueue_scripts',  [ $this, 'enqueue' ] );
        add_action( 'wp_ajax_loginaura_save',[ $this, 'ajax_save' ] );
        add_action( 'wp_ajax_loginaura_reset',[ $this,'ajax_reset' ] );
        add_filter( 'plugin_action_links_' . plugin_basename( LOGINAURA_FILE ), [ $this, 'plugin_links' ] );
        add_filter( 'admin_body_class',       [ $this, 'admin_body_class' ] );
    }

    // ── Add body class for full-width canvas styling ──
    public function admin_body_class( string $classes ): string {
        $screen = get_current_screen();
        if ( $screen && ( $screen->id === 'toplevel_page_loginaura' || $screen->base === 'toplevel_page_loginaura' ) ) {
            $classes .= ' loginaura-fullscreen';
        }
        return $classes;
    }

    public function menu(): void {
        add_menu_page(
            'LoginAura Settings',
            'LoginAura',
            'manage_options',
            LOGINAURA_SLUG,
            [ $this, 'page' ],
            'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="#a0a5aa"><path d="M10 1C6.686 1 4 3.686 4 7v1H3a1 1 0 00-1 1v9a1 1 0 001 1h14a1 1 0 001-1V9a1 1 0 00-1-1h-1V7c0-3.314-2.686-6-6-6zm0 2a4 4 0 014 4v1H6V7a4 4 0 014-4zm0 8a2 2 0 110 4 2 2 0 010-4z"/></svg>' ),
            58
        );
    }

    public function enqueue( string $hook ): void {
        if ( $hook !== 'toplevel_page_loginaura' ) return;

        wp_enqueue_style(
            'loginaura-fonts',
            LOGINAURA_URL . 'assets/fonts/fonts.css',
            [],
            LOGINAURA_VERSION
        );
        wp_enqueue_style(
            'loginaura-admin',
            LOGINAURA_URL . 'assets/css/admin.css',
            [ 'loginaura-fonts' ],
            LOGINAURA_VERSION
        );
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_media();
        wp_enqueue_script(
            'loginaura-admin',
            LOGINAURA_URL . 'assets/js/admin.js',
            [ 'jquery', 'wp-color-picker' ],
            LOGINAURA_VERSION,
            true
        );
        wp_localize_script( 'loginaura-admin', 'LoginAura', [
            'nonce'       => wp_create_nonce( 'loginaura_nonce' ),
            'ajaxurl'     => admin_url( 'admin-ajax.php' ),
            'settings'    => loginaura()->all(),
            'saved_text'  => __( 'Settings saved!', 'loginaura' ),
            'error_text'  => __( 'Something went wrong.', 'loginaura' ),
            'preview_url' => wp_login_url(),
        ] );
    }

    public function ajax_save(): void {
        check_ajax_referer( 'loginaura_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized', 403 );

        $raw  = isset( $_POST['settings'] ) ? map_deep( wp_unslash( (array) $_POST['settings'] ), 'sanitize_text_field' ) : [];
        $data = is_array( $raw ) ? $raw : [];

        // Sanitize
        $clean = $this->sanitize( $data );

        loginaura()->save( $clean );
        wp_send_json_success( [ 'message' => __( 'Settings saved!', 'loginaura' ) ] );
    }

    public function ajax_reset(): void {
        check_ajax_referer( 'loginaura_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized', 403 );

        loginaura()->save( LoginAura_Settings::defaults() );
        wp_send_json_success( [ 'message' => __( 'Settings reset to defaults.', 'loginaura' ) ] );
    }

    private function sanitize( array $data ): array {
        $defaults = LoginAura_Settings::defaults();
        $clean    = [];

        $text_keys     = [ 'theme','bg_type','logo_link_url','logo_link_title','page_title','tagline',
                           'bg_image_url','card_border_color','input_border_color','button_label',
                           'badge_text','generic_error_message',
                           'redirect_after_login','redirect_admin_role','redirect_editor_role',
                           'redirect_author_role','redirect_subscriber_role','redirect_after_logout',
                           'magic_link_label' ];
        $color_keys    = [ 'bg_color','bg_gradient_from','bg_gradient_to','card_bg_color',
                           'accent_color','button_text_color','label_color','input_bg_color',
                           'input_text_color','link_color','link_hover_color' ];
        $int_keys      = [ 'logo_width','logo_height','card_border_radius','card_width',
                           'button_radius','bg_gradient_angle',
                           'rate_limit_attempts','rate_limit_window','rate_limit_lockout' ];
        $bool_keys     = [ 'card_shadow','show_shimmer_line','show_grid','show_glow','show_badge',
                           'show_lost_password','show_back_to_site','show_remember_me',
                           'show_register_link','hide_login_errors','remove_on_uninstall',
                           'loginaura_badge','hide_wp_logo',
                           'magic_link_enabled','rate_limit_enabled','rate_limit_alert_email' ];

        foreach ( $text_keys  as $k ) $clean[$k] = sanitize_text_field( $data[$k] ?? $defaults[$k] );
        foreach ( $color_keys as $k ) $clean[$k] = sanitize_hex_color( $data[$k] ?? $defaults[$k] ) ?: $defaults[$k];
        foreach ( $int_keys   as $k ) $clean[$k] = absint( $data[$k] ?? $defaults[$k] );
        foreach ( $bool_keys  as $k ) $clean[$k] = ! empty( $data[$k] );

        $clean['logo_url']    = esc_url_raw( $data['logo_url'] ?? '' );
        $clean['custom_footer_text'] = wp_kses_post( $data['custom_footer_text'] ?? '' );
        $clean['custom_css']  = wp_strip_all_tags( $data['custom_css'] ?? '' );

        return $clean;
    }

    public function plugin_links( array $links ): array {
        $links[] = '<a href="' . admin_url( 'admin.php?page=loginaura' ) . '">Settings</a>';

        // customize_url() is not available at plugin_action_links stage — build manually
        $customizer_url = add_query_arg(
            array(
                'autofocus[panel]' => 'loginaura_panel',
                'url'              => rawurlencode( wp_login_url() ),
            ),
            admin_url( 'customize.php' )
        );
        $links[] = '<a href="' . esc_url( $customizer_url ) . '">Live Preview</a>';

        return $links;
    }

    public function page(): void {
        if ( ! current_user_can( 'manage_options' ) ) return;
        require_once LOGINAURA_DIR . 'templates/admin-page.php';
    }

    // ── Helper: render toggle row (called from template via $this) ──
    public function toggle( string $key, string $label, string $desc, array $s ): void {
        $checked = ! empty( $s[ $key ] ) ? 'checked' : '';
        ?>
        <label class="lc-toggle-row" for="lc-toggle-<?php echo esc_attr($key); ?>">
            <div class="lc-toggle-info">
                <span class="lc-toggle-label"><?php echo esc_html($label); ?></span>
                <?php if ($desc) : ?><span class="lc-toggle-desc"><?php echo esc_html($desc); ?></span><?php endif; ?>
            </div>
            <div class="lc-toggle-switch <?php echo $checked ? 'on' : ''; ?>"
                 id="lc-toggle-<?php echo esc_attr($key); ?>"
                 data-key="<?php echo esc_attr($key); ?>">
                <input type="hidden" name="<?php echo esc_attr($key); ?>" value="<?php echo $checked ? '1' : '0'; ?>">
            </div>
        </label>
        <?php
    }

}
