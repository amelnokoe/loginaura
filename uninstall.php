<?php
// ============================================================
// uninstall.php — Runs when plugin is deleted from WP admin
// ============================================================
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$loginaura_settings = get_option( 'loginaura_settings', [] );
$loginaura_remove   = ! empty( $loginaura_settings['remove_on_uninstall'] );

if ( $loginaura_remove ) {
    delete_option( 'loginaura_settings' );
}
