<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Licensing
 * Settings for the licence client that paid Login Aura add-ons use. Licences are issued by KSN License Manager.
 *
 * Login Aura itself is free and needs no key: it never contacts the licence server on its own and has no updater
 * (updates come from WordPress.org). The client is loaded only when an add-on registers (see LoginAura_Addon_License).
 *
 * Only the PUBLIC verification key is embedded. Never put a licence key or the signing private key in code.
 *
 * For tests against a local licence server (the Local site "license-hub"), set before WordPress loads, in wp-config.php:
 *   define( 'LOGINAURA_LICENSE_SERVER', 'http://license-hub.local' );
 *   define( 'LOGINAURA_LICENSE_PUBLIC_KEYS', [ '<key id>' => '<public key from the hub's Settings screen>' ] );
 * To switch add-on licensing off: define( 'LOGINAURA_LICENSING_DISABLED', true ) or use the `loginaura_licensing_enabled` filter.
 */
class LoginAura_Licensing {

    const SERVER     = 'https://ksnstudio.com';
    const KEY_ID     = 'ff51d248';
    const PUBLIC_KEY = 'y6TPE2vrKUMX9FMhIv2XymCttHVI06dqtmpeHPVWHFc';

    /** Whether add-on licensing is on. */
    public static function enabled(): bool {
        $on = ! ( defined( 'LOGINAURA_LICENSING_DISABLED' ) && LOGINAURA_LICENSING_DISABLED );
        return (bool) apply_filters( 'loginaura_licensing_enabled', $on );
    }

    /**
     * Server address and trusted public keys (key id => key).
     *
     * @return array{server: string, public_keys: array<string,string>}
     */
    public static function config(): array {
        $server = defined( 'LOGINAURA_LICENSE_SERVER' ) ? (string) LOGINAURA_LICENSE_SERVER : self::SERVER;
        $keys   = defined( 'LOGINAURA_LICENSE_PUBLIC_KEYS' ) && is_array( LOGINAURA_LICENSE_PUBLIC_KEYS )
            ? LOGINAURA_LICENSE_PUBLIC_KEYS
            : [ self::KEY_ID => self::PUBLIC_KEY ];

        $config = (array) apply_filters( 'loginaura_license_config', [ 'server' => $server, 'public_keys' => $keys ] );

        return [
            'server'      => self::clean_server( (string) ( $config['server'] ?? self::SERVER ) ),
            'public_keys' => self::clean_keys( (array) ( $config['public_keys'] ?? [] ) ),
        ];
    }

    /** A usable server address (http or https, no trailing slash), or the default when it is not one. */
    public static function clean_server( string $server ): string {
        $server = rtrim( trim( $server ), '/' );
        return preg_match( '#^https?://[A-Za-z0-9.-]+(:\d+)?(/[A-Za-z0-9._~/-]*)?$#', $server ) ? $server : self::SERVER;
    }

    /**
     * Keep only string key id => string public key pairs.
     *
     * @param array<mixed> $keys
     * @return array<string,string>
     */
    public static function clean_keys( array $keys ): array {
        $out = [];
        foreach ( $keys as $id => $key ) {
            if ( is_string( $id ) && '' !== $id && is_string( $key ) && '' !== $key ) {
                $out[ $id ] = $key;
            }
        }
        return $out;
    }

    public static function load_client(): void {
        require_once LOGINAURA_DIR . 'includes/vendor/ksn-license-client/ksn-license-client.php';
    }
}
