<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Redirects
 * Role-based login redirects and a custom logout redirect.
 *
 * Where someone was heading (a link that sent them to the login page first) always wins.
 * The role page, then the all-users page, only replace WordPress's own default.
 */
class LoginAura_Redirects {

    private static $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->hooks();
        }
        return self::$instance;
    }

    private function hooks(): void {
        add_filter( 'login_redirect',  [ $this, 'login_redirect' ],  10, 3 );
        add_filter( 'logout_redirect', [ $this, 'logout_redirect' ], 10, 3 );
    }

    /**
     * Pure: which URL (if any) should replace the default for these roles?
     *
     * @param string[]             $roles    The user's roles.
     * @param array<string,mixed>  $settings Saved settings.
     */
    public static function target_for( array $roles, array $settings ): string {
        foreach ( $roles as $role ) {
            $url = $settings[ 'redirect_role_' . $role ] ?? '';
            if ( is_string( $url ) && '' !== $url ) {
                return $url;
            }
        }
        $global = $settings['redirect_after_login'] ?? '';
        return is_string( $global ) ? $global : '';
    }

    public function login_redirect( $redirect_to, $requested_redirect_to, $user ) {
        if ( ! $user instanceof WP_User ) {
            return $redirect_to;
        }
        // The person asked for a specific page: keep it.
        if ( is_string( $requested_redirect_to ) && '' !== $requested_redirect_to ) {
            return $redirect_to;
        }
        $url = self::target_for( (array) $user->roles, loginaura()->all() );
        if ( '' === $url ) {
            return $redirect_to;
        }
        $url = esc_url_raw( $url );
        return '' !== $url ? $url : $redirect_to;
    }

    public function logout_redirect( $redirect_to, $requested_redirect_to, $user ) {
        // A logout link with its own redirect_to keeps it.
        if ( is_string( $requested_redirect_to ) && '' !== $requested_redirect_to ) {
            return $redirect_to;
        }
        $url = esc_url_raw( (string) loginaura()->get( 'redirect_after_logout', '' ) );
        return '' !== $url ? $url : $redirect_to;
    }
}
