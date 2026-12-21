<?php
defined( 'ABSPATH' ) || exit;

/**
 * LoginAura_Magic_Link
 * Passwordless login via a one-time secure email link.
 * Adds optional "Email me a login link" button below the login form.
 */
class LoginAura_Magic_Link {

    private static $instance = null;
    const TOKEN_META  = 'loginaura_magic_token';
    const EXPIRY_META = 'loginaura_magic_expiry';
    const TOKEN_EXPIRY = 600; // 10 minutes

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->hooks();
        }
        return self::$instance;
    }

    private function hooks(): void {
        add_action( 'login_form',                           [ $this, 'render_button' ] );
        add_action( 'login_enqueue_scripts',                [ $this, 'enqueue' ] );
        add_action( 'wp_ajax_nopriv_loginaura_magic_send', [ $this, 'ajax_send' ] );
        add_action( 'init',                                 [ $this, 'handle_token' ] );

        // Show error message if token was invalid/expired
        add_filter( 'login_message', [ $this, 'maybe_show_error' ] );
    }

    // ── Only run if enabled ──
    private function is_enabled(): bool {
        return ! empty( loginaura()->get( 'magic_link_enabled', false ) );
    }

    // ── Enqueue styles + JS ──
    public function enqueue(): void {
        if ( ! $this->is_enabled() ) return;

        $accent = esc_attr( loginaura()->get( 'accent_color', '#00E676' ) );
        $bg     = esc_attr( loginaura()->get( 'bg_color', '#040911' ) );

        $css = "
.loginaura-magic-divider {
    display: flex; align-items: center; gap: 10px;
    margin: 18px 0 14px; color: rgba(255,255,255,0.3);
    font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.1em;
}
.loginaura-magic-divider::before,
.loginaura-magic-divider::after {
    content: ''; flex: 1;
    height: 1px; background: rgba(255,255,255,0.08);
}
.loginaura-magic-wrap { margin-bottom: 16px; }
.loginaura-magic-email-row {
    display: none; margin-bottom: 10px;
}
.loginaura-magic-email-row.visible { display: block; }
.loginaura-magic-email-input {
    width: 100% !important;
    box-sizing: border-box !important;
    margin-bottom: 8px !important;
}
.loginaura-magic-btn {
    width: 100% !important;
    background: transparent !important;
    border: 1px solid {$accent} !important;
    color: {$accent} !important;
    border-radius: 8px !important;
    padding: 11px 20px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    cursor: pointer !important;
    font-family: inherit !important;
    transition: all 0.2s !important;
    height: auto !important;
    line-height: normal !important;
    box-shadow: none !important;
    letter-spacing: 0.01em !important;
}
.loginaura-magic-btn:hover {
    background: {$accent} !important;
    color: #000 !important;
    box-shadow: 0 4px 16px rgba(0,230,118,0.25) !important;
}
.loginaura-magic-btn:disabled {
    opacity: 0.6 !important; cursor: not-allowed !important;
}
.loginaura-magic-msg {
    display: none; margin-top: 10px;
    padding: 10px 14px; border-radius: 8px;
    font-size: 0.82rem; line-height: 1.5; text-align: center;
}
.loginaura-magic-msg.success {
    display: block;
    background: rgba(0,230,118,0.08);
    border: 1px solid rgba(0,230,118,0.2);
    color: {$accent};
}
.loginaura-magic-msg.error {
    display: block;
    background: rgba(248,113,113,0.08);
    border: 1px solid rgba(248,113,113,0.2);
    color: #f87171;
}";
        wp_add_inline_style( 'loginaura-login', $css );

        // Inline JS — no external dependency needed
        $ajax_url = esc_url( admin_url( 'admin-ajax.php' ) );
        $nonce    = wp_create_nonce( 'loginaura_magic_nonce' );
        $label    = esc_js( loginaura()->get( 'magic_link_label', '✉️ Email me a login link' ) );
        $send_txt = esc_js__( 'Send Login Link', 'loginaura' );

        $js = "
document.addEventListener('DOMContentLoaded', function() {
    var triggerBtn  = document.getElementById('loginaura-magic-trigger');
    var emailRow    = document.getElementById('loginaura-magic-email-row');
    var emailInput  = document.getElementById('loginaura-magic-email');
    var sendBtn     = document.getElementById('loginaura-magic-send');
    var msgEl       = document.getElementById('loginaura-magic-msg');

    if (!triggerBtn) return;

    triggerBtn.addEventListener('click', function() {
        emailRow.classList.add('visible');
        triggerBtn.style.display = 'none';
        // Pre-fill if username looks like an email
        var userField = document.getElementById('user_login');
        if (userField && userField.value.indexOf('@') !== -1) {
            emailInput.value = userField.value;
        }
        emailInput.focus();
    });

    sendBtn.addEventListener('click', function() {
        var email = emailInput.value.trim();
        if (!email || email.indexOf('@') === -1) {
            msgEl.className = 'loginaura-magic-msg error';
            msgEl.textContent = 'Please enter a valid email address.';
            return;
        }

        sendBtn.disabled = true;
        sendBtn.textContent = 'Sending\u2026';
        msgEl.className = 'loginaura-magic-msg';

        var fd = new FormData();
        fd.append('action', 'loginaura_magic_send');
        fd.append('nonce',  '{$nonce}');
        fd.append('email',  email);

        fetch('{$ajax_url}', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                sendBtn.disabled = false;
                sendBtn.textContent = '{$send_txt}';
                if (res.success) {
                    msgEl.className = 'loginaura-magic-msg success';
                    msgEl.textContent = res.data.message;
                    emailInput.disabled = true;
                    sendBtn.style.display = 'none';
                } else {
                    msgEl.className = 'loginaura-magic-msg error';
                    msgEl.textContent = res.data ? res.data.message : 'Something went wrong. Please try again.';
                }
            })
            .catch(function() {
                sendBtn.disabled = false;
                sendBtn.textContent = '{$send_txt}';
                msgEl.className = 'loginaura-magic-msg error';
                msgEl.textContent = 'Connection error. Please try again.';
            });
    });

    // Allow Enter key in email input
    emailInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); sendBtn.click(); }
    });
});";
        wp_add_inline_script( 'jquery', $js );
    }

    // ── Render button on login form ──
    public function render_button(): void {
        if ( ! $this->is_enabled() ) return;
        $label    = esc_html( loginaura()->get( 'magic_link_label', '✉️ Email me a login link' ) );
        $send_txt = esc_html__( 'Send Login Link', 'loginaura' );
        ?>
        <div class="loginaura-magic-wrap">
            <div class="loginaura-magic-divider">or</div>
            <div id="loginaura-magic-email-row" class="loginaura-magic-email-row">
                <input
                    type="email"
                    id="loginaura-magic-email"
                    class="input loginaura-magic-email-input"
                    placeholder="<?php esc_attr_e( 'Enter your email address', 'loginaura' ); ?>"
                    autocomplete="email"
                >
                <button type="button" id="loginaura-magic-send" class="loginaura-magic-btn">
                    <?php echo $send_txt; ?>
                </button>
            </div>
            <button type="button" id="loginaura-magic-trigger" class="loginaura-magic-btn">
                <?php echo $label; ?>
            </button>
            <div id="loginaura-magic-msg" class="loginaura-magic-msg" aria-live="polite"></div>
        </div>
        <?php
    }

    // ── AJAX: generate token and send email ──
    public function ajax_send(): void {
        check_ajax_referer( 'loginaura_magic_nonce', 'nonce' );

        $email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );

        if ( ! $email || ! is_email( $email ) ) {
            wp_send_json_error( [ 'message' => 'Please enter a valid email address.' ] );
        }

        // Always respond with success to avoid email enumeration
        $user = get_user_by( 'email', $email );
        if ( ! $user ) {
            wp_send_json_success( [ 'message' => 'If that email exists on this site, a login link has been sent. Check your inbox.' ] );
        }

        // Generate cryptographically secure token
        $token  = bin2hex( random_bytes( 32 ) );
        $expiry = time() + self::TOKEN_EXPIRY;

        update_user_meta( $user->ID, self::TOKEN_META,  $token );
        update_user_meta( $user->ID, self::EXPIRY_META, $expiry );

        // Build the login link
        $login_url = add_query_arg( [
            'loginaura_magic' => rawurlencode( $token ),
            'uid'             => $user->ID,
        ], wp_login_url() );

        // Send email
        $site      = get_bloginfo( 'name' );
        $mins      = self::TOKEN_EXPIRY / 60;
        $subject   = sprintf( '[%s] Your magic login link', $site );
        $body      = sprintf(
            "Hi %s,\n\nClick the link below to log in to %s instantly. This link expires in %d minutes and can only be used once.\n\n%s\n\nIf you didn't request this, you can safely ignore this email.\n\n— The %s Team",
            $user->display_name,
            $site,
            $mins,
            $login_url,
            $site
        );

        $headers = [ 'Content-Type: text/plain; charset=UTF-8' ];
        wp_mail( $email, $subject, $body, $headers );

        wp_send_json_success( [
            'message' => sprintf(
                'Login link sent! Check your inbox — it expires in %d minutes. You can close this page.',
                $mins
            ),
        ] );
    }

    // ── Handle token on page load ──
    public function handle_token(): void {
        $token = isset( $_GET['loginaura_magic'] ) ? sanitize_text_field( wp_unslash( $_GET['loginaura_magic'] ) ) : '';
        $uid   = isset( $_GET['uid'] ) ? absint( $_GET['uid'] ) : 0;

        if ( ! $token || ! $uid ) return;

        $user = get_userdata( $uid );
        if ( ! $user ) {
            $this->redirect_with_error( 'Invalid login link.' );
            return;
        }

        $stored_token  = get_user_meta( $uid, self::TOKEN_META, true );
        $stored_expiry = (int) get_user_meta( $uid, self::EXPIRY_META, true );

        if ( ! $stored_token || ! hash_equals( $stored_token, $token ) ) {
            $this->redirect_with_error( 'This login link is invalid. Please request a new one.' );
            return;
        }

        if ( time() > $stored_expiry ) {
            delete_user_meta( $uid, self::TOKEN_META );
            delete_user_meta( $uid, self::EXPIRY_META );
            $this->redirect_with_error( 'This login link has expired. Please request a new one.' );
            return;
        }

        // Consume token immediately — single use only
        delete_user_meta( $uid, self::TOKEN_META );
        delete_user_meta( $uid, self::EXPIRY_META );

        // Log the user in
        wp_set_current_user( $uid );
        wp_set_auth_cookie( $uid, false );
        do_action( 'wp_login', $user->user_login, $user );

        $redirect = apply_filters( 'login_redirect', admin_url(), '', $user );
        wp_safe_redirect( $redirect );
        exit;
    }

    // ── Show error message on login page ──
    public function maybe_show_error( string $message ): string {
        if ( empty( $_GET['loginaura_magic_error'] ) ) return $message;
        $error = sanitize_text_field( wp_unslash( $_GET['loginaura_magic_error'] ) );
        $message .= '<p class="message" style="border-left:4px solid #f87171;background:rgba(248,113,113,0.08);padding:12px 16px;color:#f87171;">'
            . esc_html( $error ) . '</p>';
        return $message;
    }

    private function redirect_with_error( string $message ): void {
        wp_safe_redirect( add_query_arg( 'loginaura_magic_error', rawurlencode( $message ), wp_login_url() ) );
        exit;
    }
}
