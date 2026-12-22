<?php
/**
 * Plain-PHP tests for the logic that does not need WordPress. Run: php tests/run.php
 * They cover sanitising, upgrades, redirects, the visitor address, magic-link hashing and licence status mapping.
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'LOGINAURA_SETTINGS', 'loginaura_settings' );

function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function __( $s ) { return $s; }
function sanitize_hex_color( $c ) { return preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $c ) ? $c : ''; }
function home_url() { return 'https://example.test'; }
function get_bloginfo() { return 'Example'; }

require __DIR__ . '/../includes/class-loginaura-settings.php';
require __DIR__ . '/../includes/class-loginaura-redirects.php';
require __DIR__ . '/../includes/class-loginaura-rate-limit.php';
require __DIR__ . '/../includes/class-loginaura-magic-link.php';
require __DIR__ . '/../includes/class-loginaura-licensing.php';
require __DIR__ . '/../includes/class-loginaura-addon-license.php';

$failed = 0;
$total  = 0;
function check( string $name, $actual, $expected ): void {
    global $failed, $total;
    $total++;
    if ( $actual === $expected ) {
        echo "ok   $name\n";
        return;
    }
    $failed++;
    echo "FAIL $name\n     expected " . var_export( $expected, true ) . "\n     got      " . var_export( $actual, true ) . "\n";
}

// ── css_color: valid colours pass, anything that could break out of a rule does not ──
check( 'hex', LoginAura_Settings::css_color( '#4F46E5', 'x' ), '#4f46e5' );
check( 'rgba', LoginAura_Settings::css_color( 'rgba(0,230,118,0.12)', 'x' ), 'rgba(0,230,118,0.12)' );
check( 'word', LoginAura_Settings::css_color( 'transparent', 'x' ), 'transparent' );
check( 'rule breakout', LoginAura_Settings::css_color( 'red;}body{display:none', 'x' ), 'x' );
check( 'url()', LoginAura_Settings::css_color( 'url(//evil.test/a)', 'x' ), 'x' );
check( 'expression', LoginAura_Settings::css_color( 'rgb(0,0,0);background:red', 'x' ), 'x' );
check( 'empty', LoginAura_Settings::css_color( '', 'fallback' ), 'fallback' );

// ── css_string: quotes, backslashes and angle brackets cannot end the string ──
check( 'css_string quote', LoginAura_Settings::css_string( "it's" ), "it\\27 s" );
check( 'css_string tags', LoginAura_Settings::css_string( '<b>Staff</b>' ), 'Staff' );
check( 'css_string newline', strpos( LoginAura_Settings::css_string( "a\nb" ), "\n" ), false );
check( 'css_string backslash', LoginAura_Settings::css_string( 'a\\b' ), 'a\\5c b' );

// ── clamp ──
check( 'clamp low', LoginAura_Settings::clamp_int( 0, 5, 60 ), 5 );
check( 'clamp high', LoginAura_Settings::clamp_int( 9999, 5, 60 ), 60 );
check( 'clamp text', LoginAura_Settings::clamp_int( 'abc', 5, 60 ), 5 );

// ── is_dark ──
check( 'white is light', LoginAura_Settings::is_dark( '#ffffff' ), false );
check( 'slate-800 is dark', LoginAura_Settings::is_dark( '#1e293b' ), true );
check( 'rgba dark', LoginAura_Settings::is_dark( 'rgba(10,21,32,0.9)' ), true );
check( 'short hex', LoginAura_Settings::is_dark( '#000' ), true );

// ── upgrade from 1.2.x ──
$old_dark = [ 'theme' => 'dark', 'accent_color' => '#123456', 'loginaura_badge' => true, 'button_label' => 'Sign In',
              'redirect_admin_role' => 'https://example.test/a', 'rate_limit_attempts' => 0, 'rate_limit_lockout' => 0,
              'card_border_color' => 'red;}', 'show_shimmer_line' => false ];
$new = LoginAura_Settings::migrate_settings( $old_dark, '1.2.0' );
check( 'dark keeps the old green look', $new['accent_color'], '#00E676' );
check( 'dark keeps the saved shimmer choice', $new['show_shimmer_line'], false );
check( 'credit link switched off', $new['loginaura_badge'], false );
check( 'unused button wording cleared', $new['button_label'], '' );
check( 'admin redirect moved', $new['redirect_role_administrator'], 'https://example.test/a' );
check( 'old redirect key gone', isset( $new['redirect_admin_role'] ), false );
check( 'attempts clamped', $new['rate_limit_attempts'], 2 );
check( 'lockout can no longer be 0', $new['rate_limit_lockout'], 5 );
check( 'bad border colour dropped', $new['card_border_color'], 'rgba(0,230,118,0.12)' );
$light = LoginAura_Settings::migrate_settings( [ 'theme' => 'light' ], '1.1.1' );
check( 'light becomes custom, same colours', [ $light['theme'], $light['accent_color'] ], [ 'custom', '#2563eb' ] );
$min = LoginAura_Settings::migrate_settings( [ 'theme' => 'minimal' ], '1.0.0' );
check( 'minimal keeps its look', [ $min['theme'], $min['accent_color'], $min['card_shadow'] ], [ 'minimal', '#111827', false ] );
$again = LoginAura_Settings::migrate_settings( $new, '1.3.0' );
check( 'no change when already current', $again, $new );

// ── redirects ──
$s = [ 'redirect_after_login' => 'https://example.test/all', 'redirect_role_editor' => 'https://example.test/ed' ];
check( 'role page wins', LoginAura_Redirects::target_for( [ 'editor' ], $s ), 'https://example.test/ed' );
check( 'falls back to everyone', LoginAura_Redirects::target_for( [ 'subscriber' ], $s ), 'https://example.test/all' );
check( 'custom role', LoginAura_Redirects::target_for( [ 'customer' ], [ 'redirect_role_customer' => 'https://example.test/shop' ] ), 'https://example.test/shop' );
check( 'nothing set', LoginAura_Redirects::target_for( [ 'editor' ], [] ), '' );

// ── visitor address ──
$server = [ 'REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4', 'HTTP_CF_CONNECTING_IP' => '5.6.7.8' ];
check( 'faked headers ignored by default', LoginAura_Rate_Limit::client_ip( $server ), '203.0.113.9' );
check( 'cloudflare header when chosen', LoginAura_Rate_Limit::client_ip( $server, 'HTTP_CF_CONNECTING_IP' ), '5.6.7.8' );
check( 'forwarded-for takes the last entry', LoginAura_Rate_Limit::client_ip( [ 'REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '9.9.9.9, 198.51.100.7' ], 'HTTP_X_FORWARDED_FOR' ), '198.51.100.7' );
check( 'header that is not an address', LoginAura_Rate_Limit::client_ip( [ 'REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_REAL_IP' => 'not-an-ip' ], 'HTTP_X_REAL_IP' ), '10.0.0.1' );
check( 'unknown header name ignored', LoginAura_Rate_Limit::client_ip( [ 'REMOTE_ADDR' => '10.0.0.1', 'HTTP_EVIL' => '1.1.1.1' ], 'HTTP_EVIL' ), '10.0.0.1' );
check( 'no address at all', LoginAura_Rate_Limit::client_ip( [] ), '0.0.0.0' );

// ── magic link ──
check( 'token hash is sha256', strlen( LoginAura_Magic_Link::hash_token( 'abc' ) ), 64 );
check( 'token hash is stable', LoginAura_Magic_Link::hash_token( 'abc' ), hash( 'sha256', 'abc' ) );
check( 'unknown error code prints nothing', LoginAura_Magic_Link::error_text( 'Call 555-0100' ), '' );

// ── licensing ──
check( 'server default', LoginAura_Licensing::clean_server( 'javascript:alert(1)' ), 'https://ksnstudio.com' );
check( 'server trailing slash', LoginAura_Licensing::clean_server( 'http://license-hub.local/' ), 'http://license-hub.local' );
check( 'keys filtered', LoginAura_Licensing::clean_keys( [ 'a' => 'k', 5 => 'x', 'b' => '' ] ), [ 'a' => 'k' ] );
check( 'status: no key', LoginAura_Addon_License::map_status( [ 'has_key' => false ], false ), 'inactive' );
check( 'status: active and usable', LoginAura_Addon_License::map_status( [ 'has_key' => true, 'status' => 'active' ], true ), 'active' );
check( 'status: active but token not verified', LoginAura_Addon_License::map_status( [ 'has_key' => true, 'status' => 'active' ], false ), 'unknown' );
check( 'status: expired', LoginAura_Addon_License::map_status( [ 'has_key' => true, 'status' => 'expired' ], true ), 'expired' );
check( 'status: revoked', LoginAura_Addon_License::map_status( [ 'has_key' => true, 'status' => 'revoked' ], false ), 'inactive' );

// ── setup guide ──
check( 'accent kept on the light theme', LoginAura_Settings::accent_for_theme( 'aura', '#0f172a' ), '#0f172a' );
check( 'dark accent lightened on the dark theme', LoginAura_Settings::accent_for_theme( 'dark', '#0f172a' ), '#7b7f8a' );
check( 'light accent kept on the dark theme', LoginAura_Settings::accent_for_theme( 'dark', '#fbbf24' ), '#fbbf24' );
$base  = LoginAura_Settings::defaults();
$base['custom_css'] = 'body{}'; $base['redirect_after_login'] = 'https://example.test/x'; $base['rate_limit_attempts'] = 9;
$out   = LoginAura_Settings::apply_guide( $base, [ 'theme' => 'dark', 'accent_color' => '#fbbf24', 'tagline' => 'Hi', 'magic_link_enabled' => '1', 'rate_limit_enabled' => '0' ] );
check( 'guide: theme fills colours', $out['bg_color'], LoginAura_Settings::theme_preset( 'dark' )['bg_color'] );
check( 'guide: chosen accent', $out['accent_color'], '#fbbf24' );
check( 'guide: dark accent lightened on dark', LoginAura_Settings::apply_guide( $base, [ 'theme' => 'dark', 'accent_color' => '#e11d48' ] )['accent_color'], '#ef839a' );
check( 'guide: links follow accent', $out['link_color'], '#fbbf24' );
check( 'guide: dark accent gets white text', LoginAura_Settings::apply_guide( $base, [ 'theme' => 'aura', 'accent_color' => '#e11d48' ] )['button_text_color'], '#ffffff' );
check( 'guide: light accent gets dark text', LoginAura_Settings::apply_guide( $base, [ 'accent_color' => '#fbbf24' ] )['button_text_color'], '#0f172a' );
check( 'guide: tagline', $out['tagline'], 'Hi' );
check( 'guide: switches on and off', [ $out['magic_link_enabled'], $out['rate_limit_enabled'] ], [ true, false ] );
check( 'guide: untouched fields stay', [ $out['custom_css'], $out['redirect_after_login'], $out['rate_limit_attempts'] ], [ 'body{}', 'https://example.test/x', 9 ] );
check( 'guide: bad theme ignored', LoginAura_Settings::apply_guide( $base, [ 'theme' => 'evil' ] )['theme'], $base['theme'] );
check( 'guide: bad accent ignored', LoginAura_Settings::apply_guide( $base, [ 'accent_color' => 'red;}' ] )['accent_color'], $base['accent_color'] );
check( 'guide: no answers changes nothing', LoginAura_Settings::apply_guide( $base, [] ), $base );

echo "\n$total checks, $failed failed\n";
exit( $failed ? 1 : 0 );
