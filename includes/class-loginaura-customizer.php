<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Customizer
 * Registers LoginAura settings in the WordPress Customizer
 * so users can preview changes live.
 */
class LoginAura_Customizer {

    private static $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->hooks();
        }
        return self::$instance;
    }

    private function hooks(): void {
        add_action( 'customize_register',        [ $this, 'register' ] );
        add_action( 'customize_preview_init',    [ $this, 'preview_js' ] );
        add_action( 'customize_controls_enqueue_scripts', [ $this, 'controls_js' ] );
    }

    public function register( WP_Customize_Manager $wp_customize ): void {

        // ── Panel ──
        $wp_customize->add_panel( 'loginaura_panel', [
            'title'       => '🔐 LoginAura',
            'description' => 'Customize your WordPress login page.',
            'priority'    => 200,
        ] );

        // ════════════════════════════
        // Section: Theme
        // ════════════════════════════
        $wp_customize->add_section( 'loginaura_theme', [
            'title'    => 'Theme Preset',
            'panel'    => 'loginaura_panel',
            'priority' => 10,
        ] );

        $this->add_select( $wp_customize, 'theme', 'loginaura_theme', 'Theme', [
            'dark'    => '🌑 Dark (default)',
            'light'   => '☀️ Light',
            'minimal' => '⬜ Minimal',
            'custom'  => '🎨 Custom',
        ] );

        // ════════════════════════════
        // Section: Logo & Branding
        // ════════════════════════════
        $wp_customize->add_section( 'loginaura_logo', [
            'title'    => 'Logo & Branding',
            'panel'    => 'loginaura_panel',
            'priority' => 20,
        ] );

        $this->add_image(  $wp_customize, 'logo_url',       'loginaura_logo', 'Logo Image' );
        $this->add_number( $wp_customize, 'logo_width',     'loginaura_logo', 'Logo Width (px)' );
        $this->add_number( $wp_customize, 'logo_height',    'loginaura_logo', 'Logo Height (px)' );
        $this->add_text(   $wp_customize, 'logo_link_url',  'loginaura_logo', 'Logo Link URL' );
        $this->add_text(   $wp_customize, 'logo_link_title','loginaura_logo', 'Logo Alt Text' );
        $this->add_text(   $wp_customize, 'page_title',     'loginaura_logo', 'Browser Tab Title' );
        $this->add_text(   $wp_customize, 'tagline',        'loginaura_logo', 'Tagline (below logo)' );

        // ════════════════════════════
        // Section: Background
        // ════════════════════════════
        $wp_customize->add_section( 'loginaura_bg', [
            'title'    => 'Background',
            'panel'    => 'loginaura_panel',
            'priority' => 30,
        ] );

        $this->add_select( $wp_customize, 'bg_type', 'loginaura_bg', 'Background Type', [
            'color'    => 'Solid Color',
            'gradient' => 'Gradient',
            'image'    => 'Image',
        ] );
        $this->add_color( $wp_customize, 'bg_color',           'loginaura_bg', 'Background Color' );
        $this->add_image( $wp_customize, 'bg_image_url',       'loginaura_bg', 'Background Image' );
        $this->add_color( $wp_customize, 'bg_gradient_from',   'loginaura_bg', 'Gradient From' );
        $this->add_color( $wp_customize, 'bg_gradient_to',     'loginaura_bg', 'Gradient To' );
        $this->add_number($wp_customize, 'bg_gradient_angle',  'loginaura_bg', 'Gradient Angle (deg)' );

        // ════════════════════════════
        // Section: Card / Form
        // ════════════════════════════
        $wp_customize->add_section( 'loginaura_card', [
            'title'    => 'Login Card',
            'panel'    => 'loginaura_panel',
            'priority' => 40,
        ] );

        $this->add_color(   $wp_customize, 'card_bg_color',      'loginaura_card', 'Card Background' );
        $this->add_text(    $wp_customize, 'card_border_color',  'loginaura_card', 'Card Border Color (CSS)' );
        $this->add_number(  $wp_customize, 'card_border_radius', 'loginaura_card', 'Border Radius (px)' );
        $this->add_number(  $wp_customize, 'card_width',         'loginaura_card', 'Card Width (px)' );
        $this->add_checkbox($wp_customize, 'card_shadow',        'loginaura_card', 'Show Drop Shadow' );
        $this->add_checkbox($wp_customize, 'show_shimmer_line',  'loginaura_card', 'Show Shimmer Line on Card' );

        // ════════════════════════════
        // Section: Colors & Button
        // ════════════════════════════
        $wp_customize->add_section( 'loginaura_colors', [
            'title'    => 'Colors & Button',
            'panel'    => 'loginaura_panel',
            'priority' => 50,
        ] );

        $this->add_color(  $wp_customize, 'accent_color',      'loginaura_colors', 'Accent / Button Color' );
        $this->add_color(  $wp_customize, 'button_text_color', 'loginaura_colors', 'Button Text Color' );
        $this->add_number( $wp_customize, 'button_radius',     'loginaura_colors', 'Button Border Radius (px)' );
        $this->add_text(   $wp_customize, 'button_label',      'loginaura_colors', 'Button Label' );
        $this->add_color(  $wp_customize, 'label_color',       'loginaura_colors', 'Field Label Color' );
        $this->add_color(  $wp_customize, 'input_bg_color',    'loginaura_colors', 'Input Background' );
        $this->add_text(   $wp_customize, 'input_border_color','loginaura_colors', 'Input Border Color (CSS)' );
        $this->add_color(  $wp_customize, 'input_text_color',  'loginaura_colors', 'Input Text Color' );
        $this->add_color(  $wp_customize, 'link_color',        'loginaura_colors', 'Link Color' );
        $this->add_color(  $wp_customize, 'link_hover_color',  'loginaura_colors', 'Link Hover Color' );

        // ════════════════════════════
        // Section: Effects
        // ════════════════════════════
        $wp_customize->add_section( 'loginaura_effects', [
            'title'    => 'Effects & Badge',
            'panel'    => 'loginaura_panel',
            'priority' => 60,
        ] );

        $this->add_checkbox( $wp_customize, 'show_grid',  'loginaura_effects', 'Show Grid Background' );
        $this->add_checkbox( $wp_customize, 'show_glow',  'loginaura_effects', 'Show Glow Effect' );
        $this->add_checkbox( $wp_customize, 'show_badge', 'loginaura_effects', 'Show Badge above form' );
        $this->add_text(     $wp_customize, 'badge_text', 'loginaura_effects', 'Badge Text' );

        // ════════════════════════════
        // Section: Form Options
        // ════════════════════════════
        $wp_customize->add_section( 'loginaura_form', [
            'title'    => 'Form Options',
            'panel'    => 'loginaura_panel',
            'priority' => 70,
        ] );

        $this->add_checkbox( $wp_customize, 'show_lost_password',  'loginaura_form', 'Show "Lost Password" link' );
        $this->add_checkbox( $wp_customize, 'show_back_to_site',   'loginaura_form', 'Show "Back to Site" link' );
        $this->add_checkbox( $wp_customize, 'show_remember_me',    'loginaura_form', 'Show "Remember Me" checkbox' );
        $this->add_checkbox( $wp_customize, 'show_register_link',  'loginaura_form', 'Show "Register" link' );
        $this->add_checkbox( $wp_customize, 'hide_login_errors',   'loginaura_form', 'Hide specific login error messages' );
        $this->add_text(     $wp_customize, 'generic_error_message','loginaura_form','Custom error message' );
        $this->add_textarea( $wp_customize, 'custom_footer_text',  'loginaura_form', 'Custom Footer Text (HTML ok)' );

        // ════════════════════════════
        // Section: Redirects
        // ════════════════════════════
        $wp_customize->add_section( 'loginaura_redirects', [
            'title'    => 'Redirects',
            'panel'    => 'loginaura_panel',
            'priority' => 80,
        ] );

        $this->add_text( $wp_customize, 'redirect_after_login',    'loginaura_redirects', 'After Login (all roles, URL)' );
        $this->add_text( $wp_customize, 'redirect_admin_role',     'loginaura_redirects', 'Admin Role → redirect to' );
        $this->add_text( $wp_customize, 'redirect_editor_role',    'loginaura_redirects', 'Editor Role → redirect to' );
        $this->add_text( $wp_customize, 'redirect_author_role',    'loginaura_redirects', 'Author Role → redirect to' );
        $this->add_text( $wp_customize, 'redirect_subscriber_role','loginaura_redirects', 'Subscriber Role → redirect to' );
        $this->add_text( $wp_customize, 'redirect_after_logout',   'loginaura_redirects', 'After Logout → redirect to' );

        // ════════════════════════════
        // Section: Custom CSS
        // ════════════════════════════
        $wp_customize->add_section( 'loginaura_css', [
            'title'    => 'Custom CSS',
            'panel'    => 'loginaura_panel',
            'priority' => 90,
        ] );

        $this->add_textarea( $wp_customize, 'custom_css', 'loginaura_css', 'Custom CSS (appended last)' );
    }

    // ════════════════════════════
    // Helper: Add setting + control shortcuts
    // ════════════════════════════

    private function setting_id( string $key ): string {
        return LOGINAURA_SETTINGS . '[' . $key . ']';
    }

    private function add_color( WP_Customize_Manager $c, string $key, string $section, string $label ): void {
        $default = LoginAura_Settings::defaults()[ $key ] ?? '#000000';
        $c->add_setting( $this->setting_id( $key ), [
            'default'           => $default,
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'postMessage',
        ] );
        $c->add_control( new WP_Customize_Color_Control( $c, $this->setting_id( $key ), [
            'label'   => $label,
            'section' => $section,
        ] ) );
    }

    private function add_text( WP_Customize_Manager $c, string $key, string $section, string $label ): void {
        $default = LoginAura_Settings::defaults()[ $key ] ?? '';
        $c->add_setting( $this->setting_id( $key ), [
            'default'           => $default,
            'sanitize_callback' => 'sanitize_text_field',
            'transport'         => 'postMessage',
        ] );
        $c->add_control( $this->setting_id( $key ), [
            'label'   => $label,
            'section' => $section,
            'type'    => 'text',
        ] );
    }

    private function add_textarea( WP_Customize_Manager $c, string $key, string $section, string $label ): void {
        $default = LoginAura_Settings::defaults()[ $key ] ?? '';
        $c->add_setting( $this->setting_id( $key ), [
            'default'           => $default,
            'sanitize_callback' => 'wp_kses_post',
            'transport'         => 'postMessage',
        ] );
        $c->add_control( $this->setting_id( $key ), [
            'label'   => $label,
            'section' => $section,
            'type'    => 'textarea',
        ] );
    }

    private function add_number( WP_Customize_Manager $c, string $key, string $section, string $label ): void {
        $default = LoginAura_Settings::defaults()[ $key ] ?? 0;
        $c->add_setting( $this->setting_id( $key ), [
            'default'           => $default,
            'sanitize_callback' => 'absint',
            'transport'         => 'postMessage',
        ] );
        $c->add_control( $this->setting_id( $key ), [
            'label'   => $label,
            'section' => $section,
            'type'    => 'number',
        ] );
    }

    private function add_checkbox( WP_Customize_Manager $c, string $key, string $section, string $label ): void {
        $default = LoginAura_Settings::defaults()[ $key ] ?? false;
        $c->add_setting( $this->setting_id( $key ), [
            'default'           => $default,
            'sanitize_callback' => function( $v ) { return (bool) $v; },
            'transport'         => 'postMessage',
        ] );
        $c->add_control( $this->setting_id( $key ), [
            'label'   => $label,
            'section' => $section,
            'type'    => 'checkbox',
        ] );
    }

    private function add_select( WP_Customize_Manager $c, string $key, string $section, string $label, array $choices ): void {
        $default = LoginAura_Settings::defaults()[ $key ] ?? '';
        $c->add_setting( $this->setting_id( $key ), [
            'default'           => $default,
            'sanitize_callback' => 'sanitize_text_field',
            'transport'         => 'postMessage',
        ] );
        $c->add_control( $this->setting_id( $key ), [
            'label'   => $label,
            'section' => $section,
            'type'    => 'select',
            'choices' => $choices,
        ] );
    }

    private function add_image( WP_Customize_Manager $c, string $key, string $section, string $label ): void {
        $c->add_setting( $this->setting_id( $key ), [
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
            'transport'         => 'postMessage',
        ] );
        $c->add_control( new WP_Customize_Image_Control( $c, $this->setting_id( $key ), [
            'label'   => $label,
            'section' => $section,
        ] ) );
    }

    public function preview_js(): void {
        wp_enqueue_script(
            'loginaura-customizer-preview',
            LOGINAURA_URL . 'assets/js/customizer-preview.js',
            [ 'jquery', 'customize-preview' ],
            LOGINAURA_VERSION,
            true
        );
    }

    public function controls_js(): void {
        wp_enqueue_script(
            'loginaura-customizer-controls',
            LOGINAURA_URL . 'assets/js/customizer-controls.js',
            [ 'jquery', 'customize-controls' ],
            LOGINAURA_VERSION,
            true
        );
    }
}
