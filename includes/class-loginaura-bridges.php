<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Bridges
 * One file per sibling in includes/integrations/, loaded only when that Aura plugin is registered and its switch is on.
 * A bridge uses the sibling's public API and events, nothing else.
 */
class LoginAura_Bridges {

    public static function init(): void {
        // After every plugin has registered itself.
        add_action( 'init', [ __CLASS__, 'load' ], 5 );
    }

    public static function load(): void {
        foreach ( [ 'booking-aura' => 'bridge_booking_aura' ] as $slug => $setting ) {
            if ( aura_family_has( $slug ) && loginaura()->get( $setting, true ) ) {
                require_once LOGINAURA_DIR . 'includes/integrations/' . $slug . '.php';
            }
        }
    }
}
