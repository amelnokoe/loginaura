<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings are removed only if the site owner switched on "Delete all settings on uninstall".
 *
 * @package LoginAura
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove this plugin's data from the current site.
 */
function loginaura_uninstall_site() {
    $settings = get_option( 'loginaura_settings', [] );
    if ( ! is_array( $settings ) || empty( $settings['remove_on_uninstall'] ) ) {
        return;
    }
    delete_option( 'loginaura_settings' );
    delete_option( 'loginaura_db_version' );
    delete_option( 'loginaura_onboarding' );
    delete_option( 'loginaura_guide_redirect' );
    // Preview drafts are short-lived transients; clear any that are still around.
    global $wpdb;
    $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_loginaura_draft_' ) . '%', $wpdb->esc_like( '_transient_timeout_loginaura_draft_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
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
