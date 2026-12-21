<?php
/**
 * LoginAura_Preview
 * The exact live preview in the settings screen: the real login page, drawn from the settings as they are being edited.
 *
 * How it stays safe:
 *  - The screen saves a short-lived DRAFT for the signed-in administrator. Nothing is written to the real settings.
 *  - The login page reads the draft only when all three hold: the address carries a valid one-time nonce, the visitor
 *    is a signed-in administrator, and that administrator has a draft. Everyone else always gets the saved page.
 *  - A preview request behaves like a signed-out visitor (no redirect into the dashboard, no logout), is not cached,
 *    is not indexed, and cannot be submitted.
 *
 * @package LoginAura
 */
defined( 'ABSPATH' ) || exit;

class LoginAura_Preview {

    const NONCE = 'loginaura_preview';
    const TTL   = 900; // seconds a draft lives

    private static $draft = false; // false = not looked up yet, null = not a preview request, array = the draft

    public static function init(): void {
        add_action( 'login_init', [ __CLASS__, 'prepare' ], 1 );
    }

    public static function key( int $user_id ): string {
        return 'loginaura_draft_' . $user_id;
    }

    /** Keep this administrator's draft and return the address of the preview. */
    public static function store( int $user_id, array $settings ): string {
        set_transient( self::key( $user_id ), $settings, self::TTL );
        return add_query_arg(
            [ 'loginaura_preview' => wp_create_nonce( self::NONCE ), 't' => time() ],
            wp_login_url()
        );
    }

    /** The draft for this request, or null when this is not a valid preview request. */
    public static function draft(): ?array {
        if ( false !== self::$draft ) {
            return self::$draft;
        }
        if ( ! did_action( 'init' ) ) {
            return null; // too early to know who is asking; do not remember this answer
        }
        self::$draft = null;

        global $pagenow;
        $nonce = isset( $_GET['loginaura_preview'] ) ? sanitize_text_field( wp_unslash( $_GET['loginaura_preview'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- verified just below.
        if ( '' === $nonce || 'wp-login.php' !== $pagenow ) {
            return null;
        }
        if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $nonce, self::NONCE ) ) {
            return null;
        }
        $draft = get_transient( self::key( get_current_user_id() ) );
        if ( is_array( $draft ) ) {
            self::$draft = $draft;
        }
        return self::$draft;
    }

    public static function active(): bool {
        return null !== self::draft();
    }

    /** Make a preview request look and behave like a visitor who is not signed in. */
    public static function prepare(): void {
        if ( ! self::active() ) {
            return;
        }
        nocache_headers();
        header( 'X-Robots-Tag: noindex, nofollow' );
        // Otherwise WordPress would see the administrator's cookie and redirect to the dashboard.
        remove_filter( 'authenticate', 'wp_authenticate_cookie', 30 );
        add_filter( 'login_body_class', static function ( $classes ) {
            $classes[] = 'loginaura-preview';
            return $classes;
        } );
        add_action( 'login_head', static function () {
            echo '<style>body.loginaura-preview form, body.loginaura-preview a, body.loginaura-preview button { pointer-events: none !important; } body.loginaura-preview { cursor: default; }</style>' . "\n";
        } );
        add_action( 'login_footer', static function () {
            echo '<script>document.addEventListener("submit",function(e){e.preventDefault();},true);</script>' . "\n";
        }, 99 );
    }
}
