<?php
/**
 * Plugin Name:       Login Aura
 * Plugin URI:        https://afficashpay.com/loginaura
 * Description:       Give your WordPress login page your own look: logo, colours and background. Send people to the right page after they sign in, and add sign-in by email link or a limit on failed attempts.
 * Version:           1.3.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Amel Nokoe, Kelvin Nokoe
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       loginaura
 *
 * @package LoginAura
 */

defined( 'ABSPATH' ) || exit;

define( 'LOGINAURA_VERSION',  '1.3.0' );
define( 'LOGINAURA_FILE',     __FILE__ );
define( 'LOGINAURA_DIR',      plugin_dir_path( __FILE__ ) );
define( 'LOGINAURA_URL',      plugin_dir_url( __FILE__ ) );
define( 'LOGINAURA_SLUG',     'loginaura' );
define( 'LOGINAURA_SETTINGS', 'loginaura_settings' );

require_once LOGINAURA_DIR . 'includes/aura/functions.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-settings.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-sign-in.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-bridges.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-changelog.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-icons.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-login.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-redirects.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-preview.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-magic-link.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-rate-limit.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-licensing.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-addon-license.php';
require_once LOGINAURA_DIR . 'admin/class-loginaura-admin.php';

/**
 * Start the plugin.
 */
function loginaura_init() {
    LoginAura_Settings::maybe_migrate();

    LoginAura_Settings::instance();
    LoginAura_Login::instance();
    LoginAura_Redirects::instance();
    LoginAura_Preview::init();
    LoginAura_Magic_Link::instance();
    LoginAura_Rate_Limit::instance();
    LoginAura_Bridges::init();

    if ( is_admin() ) {
        LoginAura_Admin::instance();
    }

    /**
     * Fires once Login Aura is ready. Add-ons register their licence here.
     */
    do_action( 'loginaura_loaded' );
}
add_action( 'plugins_loaded', 'loginaura_init' );

/**
 * Tell the Aura family this plugin is here (see docs/integration.md).
 */
add_filter( 'aura_family_plugins', function ( $plugins ) {
    $plugins   = is_array( $plugins ) ? $plugins : [];
    $plugins['login-aura'] = [
        'slug'     => 'login-aura',
        'name'     => 'Login Aura',
        'version'  => LOGINAURA_VERSION,
        'api'      => '1',
        'features' => [ 'login-page', 'redirects', 'magic-link', 'rate-limit', 'addon-hooks' ],
    ];
    return $plugins;
} );

/**
 * Announce a successful sign-in to the other Aura plugins and add-ons.
 * The first argument holds only ids and roles, never a name, email address or password.
 */
add_action( 'wp_login', function ( $user_login, $user ) {
    if ( ! $user instanceof WP_User ) {
        return;
    }
    do_action(
        'aura/login.succeeded',
        [ 'user_id' => (int) $user->ID, 'roles' => array_values( (array) $user->roles ) ],
        [
            'at'             => gmdate( 'Y-m-d H:i:s' ),
            'method'         => LoginAura_Sign_In::current_method(),
            'email_verified' => LoginAura_Sign_In::current_email_verified(),
        ]
    );
}, 20, 2 );

register_activation_hook( __FILE__, function () {
    if ( ! get_option( LOGINAURA_SETTINGS ) ) {
        add_option( LOGINAURA_SETTINGS, LoginAura_Settings::defaults() );
        add_option( LoginAura_Settings::DB_OPTION, LoginAura_Settings::DB_VERSION );
        add_option( LoginAura_Settings::ONBOARD_OPTION, 'pending', '', false );
        add_option( 'loginaura_guide_redirect', 1, '', false );
    }
} );
