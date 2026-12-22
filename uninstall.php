<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Data is removed only if the site owner switched on "Delete all data on uninstall" (off by default).
 *
 * @package LoginAura
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove everything Login Aura stored for the current site. Add-ons remove their own data.
 */
function loginaura_uninstall_site() {
    global $wpdb;
    $settings = get_option( 'loginaura_settings', [] );
    if ( ! is_array( $settings ) || empty( $settings['remove_on_uninstall'] ) ) {
        return;
    }
    foreach ( [ 'loginaura_settings', 'loginaura_db_version', 'loginaura_onboarding', 'loginaura_guide_redirect' ] as $option ) {
        delete_option( $option );
    }
    // Temporary data: attempt counts, pauses, email link limits, preview drafts and screen notices.
    $names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_loginaura_' ) . '%', $wpdb->esc_like( '_transient_timeout_loginaura_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    foreach ( $names as $name ) {
        delete_option( $name );
    }
    // Unused email links. Users are shared across a network, so these go once any site asks.
    delete_metadata( 'user', 0, 'loginaura_magic_token', '', true );
    delete_metadata( 'user', 0, 'loginaura_magic_expiry', '', true );
}

if ( is_multisite() ) {
    foreach ( get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) as $loginaura_site_id ) {
        switch_to_blog( (int) $loginaura_site_id );
        loginaura_uninstall_site();
        restore_current_blog();
    }
} else {
    loginaura_uninstall_site();
}
