<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Rate_Limit
 * Brute-force protection — limits failed login attempts per IP.
 * Stores attempt counts in WP transients (no DB table needed).
 */
class LoginAura_Rate_Limit {

    private static $instance = null;
    const TRANSIENT_PREFIX = 'loginaura_rl_';
    const LOCK_PREFIX      = 'loginaura_lock_';

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->hooks();
        }
        return self::$instance;
    }

    private function hooks(): void {
        add_action( 'wp_login_failed',       [ $this, 'record_failure' ] );
        add_filter( 'authenticate',          [ $this, 'check_lockout' ], 1, 3 );
        add_action( 'wp_login',              [ $this, 'clear_on_success' ], 10, 2 );
        add_filter( 'login_message',         [ $this, 'lockout_message' ] );
    }

    private function is_enabled(): bool {
        return ! empty( loginaura()->get( 'rate_limit_enabled', false ) );
    }

    private function get_ip(): string {
        $keys = [ 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' ];
        foreach ( $keys as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $ip = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) )[0] );
                if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) return $ip;
            }
        }
        return '0.0.0.0';
    }

    private function get_transient_key( string $ip ): string {
        return self::TRANSIENT_PREFIX . md5( $ip );
    }

    private function get_lock_key( string $ip ): string {
        return self::LOCK_PREFIX . md5( $ip );
    }

    // ── Record a failed attempt ──
    public function record_failure( string $username ): void {
        if ( ! $this->is_enabled() ) return;

        $ip          = $this->get_ip();
        $max         = absint( loginaura()->get( 'rate_limit_attempts', 5 ) );
        $window      = absint( loginaura()->get( 'rate_limit_window', 15 ) ) * MINUTE_IN_SECONDS;
        $lockout_dur = absint( loginaura()->get( 'rate_limit_lockout', 30 ) ) * MINUTE_IN_SECONDS;
        $tkey        = $this->get_transient_key( $ip );
        $lkey        = $this->get_lock_key( $ip );

        // Get current count
        $attempts = (int) get_transient( $tkey );
        $attempts++;
        set_transient( $tkey, $attempts, $window );

        // Lock if threshold reached
        if ( $attempts >= $max ) {
            set_transient( $lkey, time(), $lockout_dur );
            delete_transient( $tkey ); // Reset counter

            // Send admin alert if enabled
            $this->maybe_send_alert( $ip, $username, $attempts );
        }
    }

    // ── Check lockout before authentication ──
    public function check_lockout( $user, string $username, string $password ) {
        if ( ! $this->is_enabled() ) return $user;

        $ip   = $this->get_ip();
        $lkey = $this->get_lock_key( $ip );
        $lock = get_transient( $lkey );

        if ( $lock !== false ) {
            $lockout_dur = absint( loginaura()->get( 'rate_limit_lockout', 30 ) );
            return new WP_Error(
                'loginaura_locked',
                sprintf(
                    __( '<strong>Too many failed attempts.</strong> Your IP has been temporarily blocked. Please try again in %d minutes.', 'loginaura' ),
                    $lockout_dur
                )
            );
        }

        return $user;
    }

    // ── Clear on successful login ──
    public function clear_on_success( string $user_login, WP_User $user ): void {
        $ip = $this->get_ip();
        delete_transient( $this->get_transient_key( $ip ) );
        delete_transient( $this->get_lock_key( $ip ) );
    }

    // ── Show remaining attempts on login form ──
    public function lockout_message( string $message ): string {
        if ( ! $this->is_enabled() ) return $message;

        $ip      = $this->get_ip();
        $tkey    = $this->get_transient_key( $ip );
        $lkey    = $this->get_lock_key( $ip );
        $max     = absint( loginaura()->get( 'rate_limit_attempts', 5 ) );
        $attempts= (int) get_transient( $tkey );

        // Show warning when getting close
        if ( $attempts > 0 && $attempts < $max && get_transient( $lkey ) === false ) {
            $remaining = $max - $attempts;
            $message  .= '<p class="message" style="border-left:4px solid #f59e0b;background:rgba(245,158,11,0.08);padding:10px 14px;color:#f59e0b;font-size:0.85rem;">'
                . sprintf(
                    _n( '%d login attempt remaining before your IP is temporarily blocked.', '%d login attempts remaining before your IP is temporarily blocked.', $remaining, 'loginaura' ),
                    $remaining
                )
                . '</p>';
        }

        return $message;
    }

    // ── Send admin email alert ──
    private function maybe_send_alert( string $ip, string $username, int $count ): void {
        if ( ! loginaura()->get( 'rate_limit_alert_email', false ) ) return;

        $email   = get_option( 'admin_email' );
        $site    = get_bloginfo( 'name' );
        $subject = sprintf( '[%s] Security Alert: Multiple failed login attempts detected', $site );
        $body    = sprintf(
            "Hello,\n\nLoginAura has blocked an IP address after %d failed login attempts.\n\nIP Address: %s\nLast username tried: %s\nSite: %s\nTime: %s\n\nThe IP has been temporarily blocked. No action is required unless you see this repeatedly.\n\n— LoginAura Security",
            $count,
            $ip,
            $username,
            home_url(),
            current_time( 'mysql' )
        );

        wp_mail( $email, $subject, $body );
    }

    // ── Unlock an IP manually (admin use) ──
    public static function unlock_ip( string $ip ): void {
        delete_transient( self::LOCK_PREFIX      . md5( $ip ) );
        delete_transient( self::TRANSIENT_PREFIX . md5( $ip ) );
    }
}
