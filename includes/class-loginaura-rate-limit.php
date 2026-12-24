<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Rate_Limit
 * Limits failed login attempts per visitor address. Counts live in transients; no table is needed.
 *
 * The visitor address is the connection address (REMOTE_ADDR). A forwarded-for header is read only when the
 * site owner has said which one their proxy sets (Settings > Security). Reading those headers by default would let
 * anyone dodge the limit, or lock someone else out, by sending a made-up header.
 */
class LoginAura_Rate_Limit {

    private static $instance = null;
    const TRANSIENT_PREFIX = 'loginaura_rl_';
    const LOCK_PREFIX      = 'loginaura_lock_';

    /** Proxy headers the site owner can choose from. */
    const PROXY_HEADERS = [
        'HTTP_CF_CONNECTING_IP' => 'Cloudflare (CF-Connecting-IP)',
        'HTTP_X_FORWARDED_FOR'  => 'X-Forwarded-For',
        'HTTP_X_REAL_IP'        => 'X-Real-IP',
    ];

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->hooks();
        }
        return self::$instance;
    }

    private function hooks(): void {
        add_action( 'wp_login_failed', [ $this, 'record_failure' ] );
        // Checked twice: early, to refuse before the password is looked at, and late, because WordPress's own
        // password check (priority 20) ignores an earlier error and would let a correct guess in.
        add_filter( 'authenticate',    [ $this, 'check_lockout' ], 1, 3 );
        add_filter( 'authenticate',    [ $this, 'check_lockout' ], 100, 3 );
        add_action( 'wp_login',        [ $this, 'clear_on_success' ], 10, 2 );
        add_filter( 'login_message',   [ $this, 'remaining_notice' ] );
        if ( defined( 'WP_CLI' ) && WP_CLI ) {
            WP_CLI::add_command( 'loginaura unlock', [ $this, 'cli_unlock' ] );
        }
    }

    private function is_enabled(): bool {
        // Way back in for a locked-out owner: define( 'LOGINAURA_DISABLE_LIMITER', true ); in wp-config.php.
        if ( defined( 'LOGINAURA_DISABLE_LIMITER' ) && LOGINAURA_DISABLE_LIMITER ) {
            return false;
        }
        return ! empty( loginaura()->get( 'rate_limit_enabled', false ) );
    }

    // ── Settings, always inside safe bounds ──
    private function max_attempts(): int {
        return LoginAura_Settings::clamp_int( loginaura()->get( 'rate_limit_attempts', 5 ), 2, 20 );
    }
    private function window(): int {
        return LoginAura_Settings::clamp_int( loginaura()->get( 'rate_limit_window', 15 ), 5, 60 ) * MINUTE_IN_SECONDS;
    }
    private function lockout_minutes(): int {
        return LoginAura_Settings::clamp_int( loginaura()->get( 'rate_limit_lockout', 30 ), 5, 1440 );
    }

    /**
     * Pure: pick the visitor address from a server array.
     *
     * @param array<string,mixed> $server  Usually $_SERVER.
     * @param string              $header  A key of PROXY_HEADERS, or '' to use only the connection address.
     */
    public static function client_ip( array $server, string $header = '' ): string {
        if ( '' !== $header && isset( self::PROXY_HEADERS[ $header ] ) && ! empty( $server[ $header ] ) && is_string( $server[ $header ] ) ) {
            $parts = array_map( 'trim', explode( ',', $server[ $header ] ) );
            // A proxy appends the address it saw, so the last entry is the one it vouches for.
            $ip = 'HTTP_X_FORWARDED_FOR' === $header ? end( $parts ) : reset( $parts );
            if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                return $ip;
            }
        }
        $remote = isset( $server['REMOTE_ADDR'] ) && is_string( $server['REMOTE_ADDR'] ) ? trim( $server['REMOTE_ADDR'] ) : '';
        return filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '0.0.0.0';
    }

    private function get_ip(): string {
        $header = (string) loginaura()->get( 'trusted_proxy_header', '' );
        return self::client_ip( $_SERVER, $header ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated with filter_var in client_ip().
    }

    private function count_key( string $ip ): string {
        return self::TRANSIENT_PREFIX . md5( $ip );
    }

    private function lock_key( string $ip ): string {
        return self::LOCK_PREFIX . md5( $ip );
    }

    // ── Record a failed attempt ──
    public function record_failure( $username ): void {
        if ( ! $this->is_enabled() ) {
            return;
        }
        $ip = $this->get_ip();
        // A refusal while paused is not a new failure, or reloading the page would restart the pause.
        if ( false !== get_transient( $this->lock_key( $ip ) ) ) {
            return;
        }
        $attempts = (int) get_transient( $this->count_key( $ip ) ) + 1;
        set_transient( $this->count_key( $ip ), $attempts, $this->window() );

        if ( $attempts >= $this->max_attempts() ) {
            set_transient( $this->lock_key( $ip ), time(), $this->lockout_minutes() * MINUTE_IN_SECONDS );
            delete_transient( $this->count_key( $ip ) );
            $this->maybe_send_alert( $ip, (string) $username, $attempts );
        }
    }

    // ── Refuse before WordPress checks the password ──
    public function check_lockout( $user, $username = '', $password = '' ) {
        if ( ! $this->is_enabled() ) {
            return $user;
        }
        if ( false !== get_transient( $this->lock_key( $this->get_ip() ) ) ) {
            return new WP_Error(
                'loginaura_locked',
                sprintf(
                    /* translators: %d: number of minutes */
                    esc_html__( 'Too many failed attempts. Please try again in %d minutes.', 'loginaura' ),
                    $this->lockout_minutes()
                )
            );
        }
        return $user;
    }

    // ── A successful login clears the count ──
    public function clear_on_success( $user_login, $user ): void {
        $ip = $this->get_ip();
        delete_transient( $this->count_key( $ip ) );
        delete_transient( $this->lock_key( $ip ) );
    }

    // ── Tell the visitor how many tries are left ──
    public function remaining_notice( $message ) {
        if ( ! $this->is_enabled() || ! is_string( $message ) ) {
            return $message;
        }
        $ip       = $this->get_ip();
        $attempts = (int) get_transient( $this->count_key( $ip ) );
        $max      = $this->max_attempts();
        if ( $attempts > 0 && $attempts < $max && false === get_transient( $this->lock_key( $ip ) ) ) {
            $remaining = $max - $attempts;
            $message  .= '<p class="message loginaura-notice">' . esc_html( sprintf(
                /* translators: %d: attempts left */
                _n( '%d attempt left before sign-in is paused for a while.', '%d attempts left before sign-in is paused for a while.', $remaining, 'loginaura' ),
                $remaining
            ) ) . '</p>';
        }
        return $message;
    }

    // ── Email the site admin when an address is paused ──
    private function maybe_send_alert( string $ip, string $username, int $count ): void {
        if ( ! loginaura()->get( 'rate_limit_alert_email', false ) ) {
            return;
        }
        $site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
        /* translators: %s: site name */
        $subject = sprintf( __( '[%s] Sign-in paused for one address', 'loginaura' ), $site );
        $body    = sprintf(
            /* translators: 1: number of attempts, 2: IP address, 3: username tried, 4: site address, 5: time */
            __( "Login Aura paused sign-in for one address after %1\$d failed attempts.\n\nAddress: %2\$s\nLast username tried: %3\$s\nSite: %4\$s\nTime: %5\$s\n\nNo action is needed unless this keeps happening.", 'loginaura' ),
            $count,
            $ip,
            substr( sanitize_text_field( $username ), 0, 60 ),
            home_url(),
            current_time( 'mysql' )
        );
        wp_mail( get_option( 'admin_email' ), $subject, $body );
    }

    // ── Let an address back in (for the site owner) ──
    public static function unlock_ip( string $ip ): void {
        delete_transient( self::LOCK_PREFIX . md5( $ip ) );
        delete_transient( self::TRANSIENT_PREFIX . md5( $ip ) );
    }

    /**
     * Let a paused address sign in again.
     *
     * ## OPTIONS
     *
     * [<ip>]
     * : The address to unlock (it is in the alert email).
     *
     * [--all]
     * : Unlock every paused address. With a persistent object cache, name the address instead.
     *
     * ## EXAMPLES
     *
     *     wp loginaura unlock 203.0.113.7
     *     wp loginaura unlock --all
     */
    public function cli_unlock( array $args, array $assoc_args ): void {
        global $wpdb;

        if ( ! empty( $args[0] ) ) {
            self::unlock_ip( $args[0] );
            WP_CLI::success( 'Unlocked ' . $args[0] . '.' );
            return;
        }
        if ( empty( $assoc_args['all'] ) ) {
            WP_CLI::error( 'Give an address, or use --all.' );
        }
        if ( wp_using_ext_object_cache() ) {
            WP_CLI::error( 'This site uses an object cache, so paused addresses cannot be listed. Give the address instead.' );
        }
        $count = 0;
        foreach ( [ self::LOCK_PREFIX, self::TRANSIENT_PREFIX ] as $prefix ) {
            $names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_transient_' . $prefix ) . '%' ) );
            foreach ( $names as $name ) {
                delete_transient( substr( $name, strlen( '_transient_' ) ) );
                $count += self::LOCK_PREFIX === $prefix ? 1 : 0;
            }
        }
        WP_CLI::success( sprintf( 'Unlocked %d paused addresses and cleared the attempt counts.', $count ) );
    }
}
