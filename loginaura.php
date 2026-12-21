<?php
/**
 * Plugin Name:       LoginAura
 * Plugin URI:        https://afficashpay.com/loginaura
 * Description:       All-in-one WordPress login plugin. Magic link login, brute-force protection, social login, analytics, and beautiful login page design. No code needed.
 * Version:           1.2.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Amel Nokoe, Kelvin Nokoe
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       loginaura
 * Domain Path:       /languages
 *
 * @package LoginAura
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ─────────────────────────────────────────
// Constants
// ─────────────────────────────────────────
define( 'LOGINAURA_VERSION',   '1.2.0' );
define( 'LOGINAURA_FILE',      __FILE__ );
define( 'LOGINAURA_DIR',       plugin_dir_path( __FILE__ ) );
define( 'LOGINAURA_URL',       plugin_dir_url( __FILE__ ) );
define( 'LOGINAURA_SLUG',      'loginaura' );
define( 'LOGINAURA_SETTINGS',  'loginaura_settings' );

// ─────────────────────────────────────────
// Includes
// ─────────────────────────────────────────
require_once LOGINAURA_DIR . 'includes/class-loginaura-settings.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-login.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-redirects.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-customizer.php';
require_once LOGINAURA_DIR . 'admin/class-loginaura-admin.php';
require_once LOGINAURA_DIR . 'languages/loginaura-lang.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-magic-link.php';
require_once LOGINAURA_DIR . 'includes/class-loginaura-rate-limit.php';

// ─────────────────────────────────────────
// Initialize Plugin
// ─────────────────────────────────────────
function loginaura_init() {

    // Core features
    LoginAura_Settings::instance();
    LoginAura_Login::instance();
    LoginAura_Redirects::instance();
    LoginAura_Customizer::instance();

    // Admin only
    if ( is_admin() ) {
        LoginAura_Admin::instance();
    }

    // v1.2 features
    LoginAura_Magic_Link::instance();
    LoginAura_Rate_Limit::instance();
}
add_action( 'plugins_loaded', 'loginaura_init' );

// ─────────────────────────────────────────
// Activation Hook
// ─────────────────────────────────────────
function loginaura_activate() {
    $defaults = LoginAura_Settings::defaults();

    if ( ! get_option( LOGINAURA_SETTINGS ) ) {
        add_option( LOGINAURA_SETTINGS, $defaults );
    }
}
register_activation_hook( __FILE__, 'loginaura_activate' );

// ─────────────────────────────────────────
// Deactivation Hook
// ─────────────────────────────────────────
function loginaura_deactivate() {
    // Intentionally left blank
    // We keep user settings after deactivation
}
register_deactivation_hook( __FILE__, 'loginaura_deactivate' );

// ─────────────────────────────────────────
// Uninstall handled via uninstall.php
// ─────────────────────────────────────────