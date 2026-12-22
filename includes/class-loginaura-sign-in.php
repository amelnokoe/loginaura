<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Sign_In
 * The one way to sign a person in without a password (email link, and add-ons such as Google sign-in),
 * so every method gets the same checks, events and redirects. See docs/integration.md.
 */
class LoginAura_Sign_In {

    private static $method   = 'password';
    private static $verified = false;

    /** How the current sign-in was made: password, email-link, google ... */
    public static function current_method(): string {
        return self::$method;
    }

    /** True when this sign-in proved that the person reads the account's email address. */
    public static function current_email_verified(): bool {
        return self::$verified;
    }

    /**
     * Sign a person in. The caller has already proved who they are.
     *
     * @param array{email_verified?: bool, remember?: bool, redirect?: string} $args
     * @return string|WP_Error Where to send them, or why they may not sign in.
     */
    public static function sign_in( WP_User $user, string $method, array $args = [] ) {
        /**
         * Last word before a passwordless sign-in. Return a WP_Error to refuse (a blocked address, two-step rules).
         */
        $allowed = apply_filters( 'loginaura_sign_in_allowed', true, $user, $method );
        if ( is_wp_error( $allowed ) ) {
            return $allowed;
        }
        if ( true !== $allowed || ( is_multisite() && is_user_spammy( $user ) ) ) {
            return new WP_Error( 'loginaura_refused', __( 'You cannot sign in this way.', 'loginaura' ) );
        }

        self::$method   = sanitize_key( $method );
        self::$verified = ! empty( $args['email_verified'] );

        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, ! empty( $args['remember'] ) );
        do_action( 'wp_login', $user->user_login, $user );

        $requested = (string) ( $args['redirect'] ?? '' );
        $target    = '' !== $requested ? wp_validate_redirect( $requested, admin_url() ) : admin_url();

        return (string) apply_filters( 'login_redirect', $target, $requested, $user );
    }
}

/**
 * Public API for add-ons: see LoginAura_Sign_In::sign_in().
 *
 * @return string|WP_Error
 */
function loginaura_sign_in( WP_User $user, string $method, array $args = [] ) {
    return LoginAura_Sign_In::sign_in( $user, $method, $args );
}

/**
 * LoginAura_Addon_Panels
 * Add-ons put their settings on Login Aura's screen with the `loginaura_admin_panels` filter:
 *   $panels['google'] = [ 'group' => 'signin', 'label' => 'Google', 'render' => callable ];
 * Groups: design, signin, security, tools. A panel prints its own form (usually to admin-post.php).
 */
class LoginAura_Addon_Panels {

    /** @return array<string,array{group:string,label:string,render:callable}> */
    public static function all(): array {
        $out = [];
        foreach ( (array) apply_filters( 'loginaura_admin_panels', [] ) as $key => $panel ) {
            if ( preg_match( '/^[a-z0-9_-]+$/', (string) $key ) && isset( $panel['group'], $panel['label'], $panel['render'] ) && is_callable( $panel['render'] ) ) {
                $out[ (string) $key ] = $panel;
            }
        }
        return $out;
    }

    /** Go back to a panel after an add-on form, with a short message. Ends the request. */
    public static function redirect( string $panel, string $message = '', bool $error = false ): void {
        if ( '' !== $message ) {
            set_transient( 'loginaura_notice_' . get_current_user_id(), [ 'message' => $message, 'error' => $error ], MINUTE_IN_SECONDS );
        }
        wp_safe_redirect( admin_url( 'admin.php?page=' . LOGINAURA_SLUG . '&panel=' . sanitize_key( $panel ) ) );
        exit;
    }

    /** @return array{message:string,error:bool}|null */
    public static function take_notice(): ?array {
        $key    = 'loginaura_notice_' . get_current_user_id();
        $notice = get_transient( $key );
        delete_transient( $key );
        return is_array( $notice ) ? $notice : null;
    }
}
