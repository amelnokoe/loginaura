<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Redirects
 * Role-based login redirects + custom logout redirect.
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
     * After login → redirect based on role or global URL.
     */
    public function login_redirect( string $redirect_to, string $requested_redirect_to, $user ): string {
        if ( is_wp_error( $user ) ) {
            return $redirect_to;
        }

        $s = loginaura()->all();

        // Check role-specific redirects first
        if ( $user instanceof WP_User ) {
            $role_map = [
                'administrator' => $s['redirect_admin_role']      ?? '',
                'editor'        => $s['redirect_editor_role']     ?? '',
                'author'        => $s['redirect_author_role']     ?? '',
                'subscriber'    => $s['redirect_subscriber_role'] ?? '',
            ];

            foreach ( $role_map as $role => $url ) {
                if ( ! empty( $url ) && in_array( $role, (array) $user->roles, true ) ) {
                    return esc_url_raw( $url );
                }
            }
        }

        // Fall back to global redirect
        $global = $s['redirect_after_login'] ?? '';
        if ( ! empty( $global ) ) {
            return esc_url_raw( $global );
        }

        return $redirect_to;
    }

    /**
     * After logout → redirect to custom URL.
     */
    public function logout_redirect( string $redirect_to, string $requested_redirect_to, $user ): string {
        $url = loginaura()->get( 'redirect_after_logout', '' );
        if ( ! empty( $url ) ) {
            return esc_url_raw( $url );
        }
        return $redirect_to;
    }
}
