<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Addon_License
 * Licence contract for paid Login Aura add-ons.
 *
 * Each paid add-on is a separate plugin with its OWN product slug and OWN licence key on KSN License Manager
 * (planned: login-aura-sign-in, login-aura-security, login-aura-design). On the action `loginaura_loaded` it registers:
 *
 *   LoginAura_Addon_License::register( 'login-aura-security', [
 *       'name'    => 'Login Aura Security Pack',
 *       'product' => 'login-aura-security',
 *       'version' => MY_ADDON_VERSION,
 *       'file'    => MY_ADDON_FILE,        // main plugin file: enables one-click updates from the licence server
 *   ] );
 *   if ( LoginAura_Addon_License::is_feature_enabled( 'login-aura-security', 'ip-blocklist' ) ) { ... }
 *
 * What the add-on gets:
 *  - an activation panel on Login Aura's Add-ons tab (nothing to build);
 *  - signed-token checks: the Ed25519 signature, product, site and expiry are verified, so a plain "valid" flag is never trusted;
 *  - feature gating from the signed token's feature flags (set per tier on the server);
 *  - the WordPress add-on expiry policy: an expired licence keeps working and stops getting updates;
 *  - dev and staging addresses (.local, .test, localhost, staging.*) are recognised by the server and do not count toward site limits.
 *
 * The add-on needs no copy of the client: Login Aura bundles it. Never hard-code or log a licence key.
 * No PHP licence client is unbypassable; keep real value behind signed feature flags or server data.
 */
class LoginAura_Addon_License {

    /** @var array<string,object> slug => client */
    private static $clients = [];

    /** @var array<string,array<string,string>> slug => display info */
    private static $addons = [];

    /**
     * Create the licence client for an add-on. Returns null when licensing is off or the product id is not usable.
     *
     * @param array{name?: string, product: string, version: string, file?: string, channel?: string} $args
     */
    public static function register( string $slug, array $args ): ?object {
        if ( ! LoginAura_Licensing::enabled() ) {
            return null;
        }
        if ( isset( self::$clients[ $slug ] ) ) {
            return self::$clients[ $slug ];
        }
        $product = sanitize_key( (string) ( $args['product'] ?? '' ) );
        if ( '' === $product || 'login-aura' === $product ) {
            return null; // The free core has no key; an add-on needs its own product slug.
        }
        LoginAura_Licensing::load_client();

        $config = LoginAura_Licensing::config();
        $client = new \KSN\License\Client( [
            'server'      => $config['server'],
            'product'     => $product,
            'version'     => (string) ( $args['version'] ?? '' ),
            'public_keys' => $config['public_keys'],
            'plugin_file' => (string) ( $args['file'] ?? '' ),
            'channel'     => ( $args['channel'] ?? 'stable' ) === 'beta' ? 'beta' : 'stable',
        ] );

        self::$clients[ $slug ] = $client;
        self::$addons[ $slug ]  = [
            'name'    => (string) ( $args['name'] ?? $slug ),
            'product' => $product,
            'version' => (string) ( $args['version'] ?? '' ),
        ];
        add_action( 'admin_post_ksnlc_' . $product, [ $client, 'handle_form' ] );

        return $client;
    }

    public static function client( string $slug ): ?object {
        return self::$clients[ $slug ] ?? null;
    }

    /** @return array<string,array<string,string>> */
    public static function registered(): array {
        return self::$addons;
    }

    /** May the add-on run? True for an active or in-grace licence, and after expiry too (add-ons keep working, lose updates). */
    public static function can_run( string $slug ): bool {
        $client = self::client( $slug );
        return null !== $client && $client->is_valid();
    }

    /** Is a feature listed in the licence's signed token? */
    public static function is_feature_enabled( string $slug, string $feature ): bool {
        $client = self::client( $slug );
        return null !== $client && $client->is_feature_enabled( $feature );
    }

    /** full | no_updates | read_only | blocked, or '' when there is no verified token. */
    public static function access_mode( string $slug ): string {
        $client = self::client( $slug );
        return null !== $client ? (string) $client->access_mode() : '';
    }

    /**
     * Pure: turn the client's status array into active, grace, expired, inactive or unknown.
     *
     * @param array<string,mixed> $status
     */
    public static function map_status( array $status, bool $usable ): string {
        if ( empty( $status['has_key'] ) ) {
            return 'inactive';
        }
        $raw = (string) ( $status['status'] ?? '' );
        if ( 'active' === $raw ) {
            return $usable ? 'active' : 'unknown';
        }
        if ( in_array( $raw, [ 'grace', 'expired' ], true ) ) {
            return $raw;
        }
        if ( in_array( $raw, [ 'suspended', 'revoked', 'invalid', 'inactive' ], true ) ) {
            return 'inactive';
        }
        return 'unknown';
    }

    public static function status_label( string $status ): string {
        $labels = [
            'active'   => __( 'Licence active', 'loginaura' ),
            'grace'    => __( 'Licence expired, in grace period', 'loginaura' ),
            'expired'  => __( 'Licence expired: no more updates', 'loginaura' ),
            'inactive' => __( 'Not activated', 'loginaura' ),
            'unknown'  => __( 'Not checked yet', 'loginaura' ),
        ];
        return $labels[ $status ] ?? $labels['unknown'];
    }

    /** Status keyword for one registered add-on. */
    public static function status_of( string $slug ): string {
        $client = self::client( $slug );
        return null === $client ? 'unknown' : self::map_status( (array) $client->status(), $client->is_valid() );
    }
}
