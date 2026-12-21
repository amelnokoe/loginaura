<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Customizer
 * The same settings in the WordPress Customizer, so changes can be previewed on the login page.
 *
 * Settings are stored in the plugin's own option (type "option"), the same place the settings screen saves to.
 * Each change reloads the preview; the login page is drawn by PHP, so there is nothing to patch live.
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
        add_action( 'customize_register',                 [ $this, 'register' ] );
        add_action( 'customize_controls_enqueue_scripts', [ $this, 'controls_js' ] );
    }

    private function setting_id( string $key ): string {
        return LOGINAURA_SETTINGS . '[' . $key . ']';
    }

    public function register( WP_Customize_Manager $c ): void {
        $c->add_panel( 'loginaura_panel', [
            'title'       => __( 'Login Aura', 'loginaura' ),
            'description' => __( 'Change how your login page looks. The preview shows your login page.', 'loginaura' ),
            'priority'    => 200,
            'capability'  => 'manage_options',
        ] );

        $sections = [
            'theme' => [ __( 'Theme', 'loginaura' ), [
                [ 'select', 'theme', __( 'Theme', 'loginaura' ), [
                    'aura'    => __( 'Aura', 'loginaura' ),
                    'dark'    => __( 'Dark', 'loginaura' ),
                    'minimal' => __( 'Minimal', 'loginaura' ),
                    'custom'  => __( 'Custom', 'loginaura' ),
                ] ],
            ] ],
            'logo' => [ __( 'Logo and text', 'loginaura' ), [
                [ 'image',  'logo_url',        __( 'Logo', 'loginaura' ) ],
                [ 'number', 'logo_width',      __( 'Logo width (px)', 'loginaura' ) ],
                [ 'number', 'logo_height',     __( 'Logo height (px)', 'loginaura' ) ],
                [ 'url',    'logo_link_url',   __( 'Logo links to', 'loginaura' ) ],
                [ 'text',   'logo_link_title', __( 'Logo text for screen readers', 'loginaura' ) ],
                [ 'text',   'page_title',      __( 'Browser tab title', 'loginaura' ) ],
                [ 'text',   'tagline',         __( 'Line under the logo', 'loginaura' ) ],
            ] ],
            'bg' => [ __( 'Background', 'loginaura' ), [
                [ 'select', 'bg_type', __( 'Background', 'loginaura' ), [
                    'color'    => __( 'Plain colour', 'loginaura' ),
                    'gradient' => __( 'Gradient', 'loginaura' ),
                    'image'    => __( 'Image', 'loginaura' ),
                ] ],
                [ 'color',  'bg_color',          __( 'Colour', 'loginaura' ) ],
                [ 'image',  'bg_image_url',      __( 'Image', 'loginaura' ) ],
                [ 'color',  'bg_gradient_from',  __( 'Gradient from', 'loginaura' ) ],
                [ 'color',  'bg_gradient_to',    __( 'Gradient to', 'loginaura' ) ],
                [ 'number', 'bg_gradient_angle', __( 'Gradient angle (degrees)', 'loginaura' ) ],
            ] ],
            'card' => [ __( 'Login card', 'loginaura' ), [
                [ 'color',    'card_bg_color',      __( 'Card colour', 'loginaura' ) ],
                [ 'cssc',     'card_border_color',  __( 'Card border colour', 'loginaura' ) ],
                [ 'number',   'card_border_radius', __( 'Corner radius (px)', 'loginaura' ) ],
                [ 'number',   'card_width',         __( 'Card width (px)', 'loginaura' ) ],
                [ 'checkbox', 'card_shadow',        __( 'Soft shadow', 'loginaura' ) ],
                [ 'checkbox', 'show_shimmer_line',  __( 'Line across the top of the card', 'loginaura' ) ],
            ] ],
            'colors' => [ __( 'Colours and button', 'loginaura' ), [
                [ 'color',  'accent_color',       __( 'Accent and button colour', 'loginaura' ) ],
                [ 'color',  'button_text_color',  __( 'Button text colour', 'loginaura' ) ],
                [ 'number', 'button_radius',      __( 'Button corner radius (px)', 'loginaura' ) ],
                [ 'text',   'button_label',       __( 'Button wording (blank for the WordPress wording)', 'loginaura' ) ],
                [ 'color',  'label_color',        __( 'Field label colour', 'loginaura' ) ],
                [ 'color',  'input_bg_color',     __( 'Field background', 'loginaura' ) ],
                [ 'cssc',   'input_border_color', __( 'Field border colour', 'loginaura' ) ],
                [ 'color',  'input_text_color',   __( 'Field text colour', 'loginaura' ) ],
                [ 'color',  'link_color',         __( 'Link colour', 'loginaura' ) ],
                [ 'color',  'link_hover_color',   __( 'Link hover colour', 'loginaura' ) ],
            ] ],
            'effects' => [ __( 'Effects', 'loginaura' ), [
                [ 'checkbox', 'show_grid',  __( 'Grid behind the page', 'loginaura' ) ],
                [ 'checkbox', 'show_glow',  __( 'Glow behind the card', 'loginaura' ) ],
                [ 'checkbox', 'show_badge', __( 'Label above the form', 'loginaura' ) ],
                [ 'text',     'badge_text', __( 'Label text', 'loginaura' ) ],
            ] ],
            'form' => [ __( 'Form', 'loginaura' ), [
                [ 'checkbox', 'show_lost_password',  __( 'Show the lost password link', 'loginaura' ) ],
                [ 'checkbox', 'show_back_to_site',   __( 'Show the link back to the site', 'loginaura' ) ],
                [ 'checkbox', 'show_remember_me',    __( 'Show Remember me', 'loginaura' ) ],
                [ 'checkbox', 'show_register_link',  __( 'Show the register link', 'loginaura' ) ],
                [ 'checkbox', 'hide_login_errors',   __( 'Use one general error message', 'loginaura' ) ],
                [ 'text',     'generic_error_message', __( 'General error message', 'loginaura' ) ],
                [ 'textarea', 'custom_footer_text',  __( 'Footer text', 'loginaura' ) ],
            ] ],
            'redirects' => [ __( 'Redirects', 'loginaura' ), [
                [ 'url', 'redirect_after_login',  __( 'After login, everyone goes to', 'loginaura' ) ],
                [ 'url', 'redirect_after_logout', __( 'After logout, go to', 'loginaura' ) ],
            ] ],
            'css' => [ __( 'Custom CSS', 'loginaura' ), [
                [ 'textarea', 'custom_css', __( 'Your CSS, added last', 'loginaura' ) ],
            ] ],
        ];

        $priority = 10;
        foreach ( $sections as $id => $section ) {
            $section_id = 'loginaura_' . $id;
            $c->add_section( $section_id, [
                'title'      => $section[0],
                'panel'      => 'loginaura_panel',
                'priority'   => $priority,
                'capability' => 'manage_options',
            ] );
            $priority += 10;
            foreach ( $section[1] as $field ) {
                $this->add_field( $c, $section_id, $field );
            }
        }
    }

    /**
     * @param array $field [ type, key, label, choices? ]
     */
    private function add_field( WP_Customize_Manager $c, string $section, array $field ): void {
        list( $type, $key, $label ) = $field;
        $default = LoginAura_Settings::defaults()[ $key ] ?? '';
        $id      = $this->setting_id( $key );

        $callbacks = [
            'color'    => static function ( $v ) use ( $default ) { return sanitize_hex_color( $v ) ?: $default; },
            'cssc'     => static function ( $v ) use ( $default ) { return LoginAura_Settings::css_color( $v, (string) $default ); },
            'text'     => 'sanitize_text_field',
            'textarea' => static function ( $v ) { return $v; },
            'url'      => 'esc_url_raw',
            'image'    => 'esc_url_raw',
            'number'   => 'absint',
            'checkbox' => static function ( $v ) { return (bool) $v; },
            'select'   => 'sanitize_text_field',
        ];
        if ( 'textarea' === $type ) {
            $callbacks['textarea'] = 'custom_footer_text' === $key ? 'wp_kses_post' : 'wp_strip_all_tags';
        }

        $c->add_setting( $id, [
            'type'              => 'option',
            'default'           => $default,
            'capability'        => 'manage_options',
            'sanitize_callback' => $callbacks[ $type ],
            'transport'         => 'refresh',
        ] );

        if ( 'color' === $type ) {
            $c->add_control( new WP_Customize_Color_Control( $c, $id, [ 'label' => $label, 'section' => $section ] ) );
        } elseif ( 'image' === $type ) {
            $c->add_control( new WP_Customize_Image_Control( $c, $id, [ 'label' => $label, 'section' => $section ] ) );
        } else {
            $control = [ 'label' => $label, 'section' => $section, 'type' => 'cssc' === $type ? 'text' : $type ];
            if ( 'select' === $type ) {
                $control['choices'] = $field[3];
            }
            $c->add_control( $id, $control );
        }
    }

    public function controls_js(): void {
        wp_enqueue_script(
            'loginaura-customizer-controls',
            LOGINAURA_URL . 'assets/js/customizer-controls.js',
            [ 'jquery', 'customize-controls' ],
            LOGINAURA_VERSION,
            true
        );
        wp_localize_script( 'loginaura-customizer-controls', 'LoginAuraPresets', [
            'option'  => LOGINAURA_SETTINGS,
            'presets' => LoginAura_Settings::offered_presets(),
        ] );
    }
}
