<?php
/**
 * LoginAura uninstall handler.
 *
 * @package LoginAura
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

$settings = get_option( 'loginaura_settings', [] );

if ( is_array( $settings ) && ! empty( $settings['remove_on_uninstall'] ) ) {
    delete_option( 'loginaura_settings' );
}