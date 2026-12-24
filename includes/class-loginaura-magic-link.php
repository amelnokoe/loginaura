<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Magic_Link
 * Sign in with a one-time link sent by email.
 *
 * - The link carries a random token. Only a hash of it is stored, so a copy of the database does not hold working links.
 * - A link works once and for ten minutes. It is checked only on wp-login.php.
 * - Opening a link only shows a button; signing in takes the click, so email scanners cannot use the link up.
 * - The answer to "send me a link" is the same whether or not the address belongs to a user.
 * - Requests are limited per address and per visitor, so the form cannot be used to flood someone's inbox.
 * - A magic link signs in without a password. Two-step sign-in plugins hook the password check and will not see it;
 *   sites that need that can turn this off for some roles with the `loginaura_magic_link_allowed` filter.
 */
class LoginAura_Magic_Link {

    private static $instance = null;
    const TOKEN_META   = 'loginaura_magic_token';   // sha256 of the token
    const EXPIRY_META  = 'loginaura_magic_expiry';
    const TOKEN_EXPIRY = 600; // 10 minutes
    const MAX_PER_EMAIL = 3;   // per 10 minutes
    const MAX_PER_VISITOR = 10; // per 10 minutes

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->hooks();
        }
        return self::$instance;
    }

    private function hooks(): void {
        add_action( 'login_form',                          [ $this, 'render_button' ] );
        add_action( 'login_enqueue_scripts',               [ $this, 'enqueue' ] );
        add_action( 'wp_ajax_nopriv_loginaura_magic_send', [ $this, 'ajax_send' ] );
        add_action( 'wp_ajax_loginaura_magic_send',        [ $this, 'ajax_send' ] );
        add_action( 'login_init',                          [ $this, 'handle_token' ] );
        add_filter( 'login_message',                       [ $this, 'maybe_show_error' ] );
    }

    private function is_enabled(): bool {
        return ! empty( loginaura()->get( 'magic_link_enabled', false ) );
    }

    private function label(): string {
        $label = trim( (string) loginaura()->get( 'magic_link_label', '' ) );
        return '' !== $label ? $label : __( 'Email me a login link', 'loginaura' );
    }

    /** Pure: the hash that is stored for a token. */
    public static function hash_token( string $token ): string {
        return hash( 'sha256', $token );
    }

    // ── Script for the button (styles live in assets/css/login.css) ──
    public function enqueue(): void {
        if ( ! $this->is_enabled() ) {
            return;
        }
        $config = [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'loginaura_magic_nonce' ),
            'i18n'    => [
                'send'    => __( 'Send the link', 'loginaura' ),
                'sending' => __( 'Sending…', 'loginaura' ),
                'invalid' => __( 'Enter a valid email address.', 'loginaura' ),
                'failed'  => __( 'Something went wrong. Please try again.', 'loginaura' ),
            ],
        ];
        wp_enqueue_script( 'loginaura-magic-link', LOGINAURA_URL . 'assets/js/magic-link.js', [], LOGINAURA_VERSION, true );
        wp_add_inline_script( 'loginaura-magic-link', 'window.loginauraMagic = ' . wp_json_encode( $config ) . ';', 'before' );
    }

    // ── The button on the login form ──
    public function render_button(): void {
        if ( ! $this->is_enabled() ) {
            return;
        }
        ?>
        <div class="loginaura-magic-wrap">
            <div class="loginaura-magic-divider"><span><?php esc_html_e( 'or', 'loginaura' ); ?></span></div>
            <div id="loginaura-magic-email-row" class="loginaura-magic-email-row">
                <label class="screen-reader-text" for="loginaura-magic-email"><?php esc_html_e( 'Email address', 'loginaura' ); ?></label>
                <input type="email" id="loginaura-magic-email" class="input loginaura-magic-email-input"
                    placeholder="<?php esc_attr_e( 'Your email address', 'loginaura' ); ?>" autocomplete="email">
                <button type="button" id="loginaura-magic-send" class="loginaura-magic-btn"><?php esc_html_e( 'Send the link', 'loginaura' ); ?></button>
            </div>
            <button type="button" id="loginaura-magic-trigger" class="loginaura-magic-btn"><?php echo esc_html( $this->label() ); ?></button>
            <div id="loginaura-magic-msg" class="loginaura-magic-msg" role="status" aria-live="polite"></div>
        </div>
        <?php
    }

    /** Count a request against a limit. Returns false once the limit is used up. */
    private function allow( string $key, int $max ): bool {
        $key   = 'loginaura_ml_' . md5( $key );
        $count = (int) get_transient( $key );
        if ( $count >= $max ) {
            return false;
        }
        set_transient( $key, $count + 1, self::TOKEN_EXPIRY );
        return true;
    }

    // ── Ask for a link ──
    public function ajax_send(): void {
        if ( ! $this->is_enabled() ) {
            wp_send_json_error( [ 'message' => __( 'Magic links are switched off.', 'loginaura' ) ], 403 );
        }
        check_ajax_referer( 'loginaura_magic_nonce', 'nonce' );

        $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
        if ( ! $email || ! is_email( $email ) ) {
            wp_send_json_error( [ 'message' => __( 'Enter a valid email address.', 'loginaura' ) ] );
        }

        $visitor = LoginAura_Rate_Limit::client_ip( $_SERVER, (string) loginaura()->get( 'trusted_proxy_header', '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        if ( ! $this->allow( 'v' . $visitor, self::MAX_PER_VISITOR ) || ! $this->allow( 'e' . strtolower( $email ), self::MAX_PER_EMAIL ) ) {
            wp_send_json_error( [ 'message' => __( 'Too many requests. Please wait a few minutes and try again.', 'loginaura' ) ], 429 );
        }

        // The same answer whether or not the address belongs to someone.
        $reply = [ 'message' => sprintf(
            /* translators: %d: minutes */
            __( 'If that address belongs to an account, a login link is on its way. It works for %d minutes.', 'loginaura' ),
            (int) ( self::TOKEN_EXPIRY / 60 )
        ) ];

        $user = get_user_by( 'email', $email );
        if ( ! $user || ! apply_filters( 'loginaura_magic_link_allowed', true, $user ) ) {
            wp_send_json_success( $reply );
        }

        $token = bin2hex( random_bytes( 32 ) );
        update_user_meta( $user->ID, self::TOKEN_META, self::hash_token( $token ) );
        update_user_meta( $user->ID, self::EXPIRY_META, time() + self::TOKEN_EXPIRY );

        $redirect = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), '' ) : '';
        $url      = self::link_url( $token, $user->ID, admin_url() === $redirect ? '' : $redirect );
        $site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
        $body  = sprintf(
            /* translators: 1: person's name, 2: site name, 3: minutes, 4: link */
            __( "Hello %1\$s,\n\nUse this link to sign in to %2\$s. It works once and expires in %3\$d minutes.\n\n%4\$s\n\nIf you did not ask for it, you can ignore this email.", 'loginaura' ),
            $user->display_name,
            $site,
            (int) ( self::TOKEN_EXPIRY / 60 ),
            $url
        );
        /* translators: %s: site name */
        wp_mail( $user->user_email, sprintf( __( '[%s] Your login link', 'loginaura' ), $site ), $body );

        wp_send_json_success( $reply );
    }

    private static function link_url( string $token, int $uid, string $redirect ): string {
        $args = [ 'loginaura_magic' => $token, 'uid' => $uid ];
        if ( '' !== $redirect ) {
            $args['redirect_to'] = rawurlencode( $redirect );
        }
        return add_query_arg( $args, wp_login_url() );
    }

    // ── Use a link ──
    public function handle_token(): void {
        if ( empty( $_GET['loginaura_magic'] ) || empty( $_GET['uid'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- the token is the credential.
            return;
        }
        $token = sanitize_text_field( wp_unslash( $_GET['loginaura_magic'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
        $uid   = absint( $_GET['uid'] ); // phpcs:ignore WordPress.Security.NonceVerification

        if ( ! $this->is_enabled() || ! get_userdata( $uid ) ) {
            $this->back_with_error( 'invalid' );
        }
        $stored  = (string) get_user_meta( $uid, self::TOKEN_META, true );
        $expires = (int) get_user_meta( $uid, self::EXPIRY_META, true );

        // A wrong token must not burn the real link, so only a match (or an expired one) is forgotten.
        if ( '' === $stored || ! hash_equals( $stored, self::hash_token( $token ) ) ) {
            $this->back_with_error( 'invalid' );
        }
        if ( time() > $expires ) {
            delete_user_meta( $uid, self::TOKEN_META );
            delete_user_meta( $uid, self::EXPIRY_META );
            $this->back_with_error( 'expired' );
        }
        $user = get_userdata( $uid );
        if ( ! $user || ! apply_filters( 'loginaura_magic_link_allowed', true, $user ) ) {
            $this->back_with_error( 'invalid' );
        }

        $requested = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        $posted    = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && ! empty( $_POST['loginaura_confirm'] ); // phpcs:ignore WordPress.Security.NonceVerification
        if ( ! $posted ) {
            $this->confirm_screen( $user, self::link_url( $token, $uid, $requested ) );
        }
        // A link works once: only the request that removes the token signs in.
        if ( ! delete_user_meta( $uid, self::TOKEN_META, $stored ) ) {
            $this->back_with_error( 'invalid' );
        }
        delete_user_meta( $uid, self::EXPIRY_META );

        // Following the link proves the person reads that mailbox.
        $redirect = loginaura_sign_in( $user, 'email-link', [ 'email_verified' => true, 'redirect' => $requested ] );
        if ( is_wp_error( $redirect ) ) {
            $this->back_with_error( 'invalid' );
        }
        wp_safe_redirect( $redirect );
        exit;
    }

    /** Show the button that finishes signing in. Ends the request. */
    private function confirm_screen( WP_User $user, string $action ): void {
        /* translators: %s: person's name */
        $text = sprintf( __( 'Sign in as %s?', 'loginaura' ), $user->display_name );
        login_header( __( 'Confirm sign-in', 'loginaura' ), '<p class="message">' . esc_html( $text ) . '</p>' );
        ?>
        <form id="loginform" method="post" action="<?php echo esc_url( $action ); ?>">
            <input type="hidden" name="loginaura_confirm" value="1">
            <p class="submit">
                <input type="submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Sign in', 'loginaura' ); ?>">
            </p>
        </form>
        <?php
        login_footer();
        exit;
    }

    /** Fixed wording for each error code; nothing from the address is printed. */
    public static function error_text( string $code ): string {
        $messages = [
            'invalid' => __( 'This login link is not valid. Ask for a new one.', 'loginaura' ),
            'expired' => __( 'This login link has expired. Ask for a new one.', 'loginaura' ),
        ];
        return $messages[ $code ] ?? '';
    }

    public function maybe_show_error( $message ) {
        if ( empty( $_GET['loginaura_magic_error'] ) || ! is_string( $message ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            return $message;
        }
        $text = self::error_text( sanitize_key( wp_unslash( $_GET['loginaura_magic_error'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
        return '' === $text ? $message : $message . '<p class="message loginaura-notice loginaura-notice-error">' . esc_html( $text ) . '</p>';
    }

    private function back_with_error( string $code ): void {
        wp_safe_redirect( add_query_arg( 'loginaura_magic_error', $code, wp_login_url() ) );
        exit;
    }
}
