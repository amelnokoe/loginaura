<?php defined( 'ABSPATH' ) || exit; $s = loginaura()->all(); ?>
<div class="lc-wrap">

    <!-- Header -->
    <div class="lc-header">
        <div class="lc-header-left">
            <div class="lc-logo-mark">🔐</div>
            <div>
                <h1 class="lc-title">LoginAura <span class="lc-version-badge">v<?php echo esc_html( LOGINAURA_VERSION ); ?></span></h1>
                <p class="lc-sub">Transform your WordPress login page</p>
            </div>
        </div>
        <div class="lc-header-right">
            <a href="<?php echo esc_url( wp_login_url() ); ?>" target="_blank" class="lc-btn lc-btn-ghost">
                👁 Preview Login Page
            </a>
            <a href="<?php echo esc_url( add_query_arg( array( 'autofocus[panel]' => 'loginaura_panel', 'url' => rawurlencode( wp_login_url() ) ), admin_url( 'customize.php' ) ) ); ?>" class="lc-btn lc-btn-ghost">
                🎨 Live Customizer
            </a>
            <button id="lc-save" class="lc-btn lc-btn-primary">
                <span class="lc-btn-text">Save Settings</span>
                <span class="lc-btn-loading" style="display:none">Saving…</span>
            </button>
        </div>
    </div>

    <div id="lc-saved-notice" class="lc-notice lc-notice-success" style="background:rgba(34,197,94,0.07);border:1px solid rgba(34,197,94,0.2);color:#22C55E;" style="display:none">
        ✅ Settings saved successfully!
    </div>

    <!-- Tabs -->
    <div class="lc-tabs">
        <button class="lc-tab active" data-tab="theme">🎨 Theme</button>
        <button class="lc-tab" data-tab="logo">🖼 Logo</button>
        <button class="lc-tab" data-tab="colors">🎨 Colors</button>
        <button class="lc-tab" data-tab="form">⚙️ Form</button>
        <button class="lc-tab" data-tab="redirects">↪️ Redirects</button>
        <button class="lc-tab" data-tab="css">💻 Custom CSS</button>
        <button class="lc-tab" data-tab="advanced">🔧 Advanced</button>
        <button class="lc-tab" data-tab="magic-link">✉️ Magic Link</button>
        <button class="lc-tab" data-tab="security">🛡️ Security</button>
    </div>

    <form id="lc-form">

    <!-- ── TAB: Theme ── -->
    <div class="lc-panel active" id="lc-tab-theme">
        <div class="lc-section">
            <h2 class="lc-section-title">Choose Your Theme Preset</h2>
            <p class="lc-section-desc">Pick a starting point. You can fine-tune every detail in the other tabs.</p>
            <div class="lc-theme-grid">
                <?php
                $loginaura_themes = [
                    'dark'    => [ 'icon' => '🌑', 'name' => 'Dark',    'desc' => 'Dark background, green accent. Perfect for SaaS and dev tools.' ],
                    'light'   => [ 'icon' => '☀️', 'name' => 'Light',   'desc' => 'Clean white card on light grey. Classic and professional.' ],
                    'minimal' => [ 'icon' => '⬜', 'name' => 'Minimal', 'desc' => 'Pure white, no effects. Ultra clean for magazines and blogs.' ],
                    'custom'  => [ 'icon' => '🎨', 'name' => 'Custom',  'desc' => 'Use your own colors from the Colors tab.' ],
                ];
                foreach ( $loginaura_themes as $loginaura_theme_key => $loginaura_t ) : ?>
                <label class="lc-theme-card <?php echo $s['theme'] === $loginaura_theme_key ? 'selected' : ''; ?>">
                    <input type="radio" name="theme" value="<?php echo esc_attr( $loginaura_theme_key ); ?>"
                        <?php checked( $s['theme'], $loginaura_theme_key ); ?> style="display:none">
                    <div class="lc-theme-preview lc-preview-<?php echo esc_attr( $loginaura_theme_key ); ?>">
                        <div class="lc-preview-card">
                            <div class="lc-preview-logo"></div>
                            <div class="lc-preview-field"></div>
                            <div class="lc-preview-field"></div>
                            <div class="lc-preview-btn"></div>
                        </div>
                    </div>
                    <div class="lc-theme-info">
                        <strong><?php echo esc_html( $loginaura_t['icon'] ) . ' ' . esc_html( $loginaura_t['name'] ); ?></strong>
                        <span><?php echo esc_html( $loginaura_t['desc'] ); ?></span>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="lc-section">
            <h2 class="lc-section-title">Effects</h2>
            <div class="lc-toggles">
                <?php $this->toggle( 'show_grid',        'Grid Background',      'Subtle dot/line grid behind the login page', $s ); ?>
                <?php $this->toggle( 'show_glow',        'Glow Effect',          'Radial color glow behind the login card', $s ); ?>
                <?php $this->toggle( 'show_shimmer_line','Shimmer Line on Card', 'Glowing line at the top of the form card', $s ); ?>
                <?php $this->toggle( 'show_badge',       'Show Badge',           'Small label badge above the login form', $s ); ?>
            </div>
            <div class="lc-field" id="lc-badge-text-wrap" <?php echo empty($s['show_badge']) ? 'style="display:none"' : ''; ?>>
                <label>Badge Text</label>
                <input type="text" name="badge_text" value="<?php echo esc_attr( $s['badge_text'] ); ?>" placeholder="⚡ Admin Portal">
            </div>
        </div>
    </div>

    <!-- ── TAB: Logo ── -->
    <div class="lc-panel" id="lc-tab-logo">
        <div class="lc-section">
            <h2 class="lc-section-title">Logo</h2>
            <div class="lc-logo-upload-area">
                <div class="lc-logo-preview" id="lc-logo-preview">
                    <?php if ( $s['logo_url'] ) : ?>
                        <img src="<?php echo esc_url( $s['logo_url'] ); ?>" alt="Logo preview">
                    <?php else : ?>
                        <span>No logo — click to upload</span>
                    <?php endif; ?>
                </div>
                <div class="lc-logo-actions">
                    <button type="button" id="lc-upload-logo" class="lc-btn lc-btn-ghost">📁 Upload Logo</button>
                    <button type="button" id="lc-remove-logo" class="lc-btn lc-btn-danger" <?php echo empty($s['logo_url']) ? 'style="display:none"' : ''; ?>>✕ Remove</button>
                </div>
                <input type="hidden" name="logo_url" id="lc-logo-url" value="<?php echo esc_url( $s['logo_url'] ); ?>">
            </div>
            <div class="lc-row">
                <div class="lc-field">
                    <label>Logo Width (px)</label>
                    <input type="number" name="logo_width" value="<?php echo absint($s['logo_width']); ?>" min="40" max="400">
                </div>
                <div class="lc-field">
                    <label>Logo Height (px)</label>
                    <input type="number" name="logo_height" value="<?php echo absint($s['logo_height']); ?>" min="20" max="200">
                </div>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title">Branding Text</h2>
            <div class="lc-field">
                <label>Browser Tab Title</label>
                <input type="text" name="page_title" value="<?php echo esc_attr($s['page_title']); ?>" placeholder="My Site — Login">
            </div>
            <div class="lc-field">
                <label>Tagline <span class="lc-badge-pro">PRO</span></label>
                <input type="text" name="tagline" value="" placeholder="Sign in to your account" disabled>
                <span class="lc-hint">Available in LoginAura Pro</span>
            </div>
            <div class="lc-row">
                <div class="lc-field">
                    <label>Logo Link URL</label>
                    <input type="url" name="logo_link_url" value="<?php echo esc_url($s['logo_link_url']); ?>" placeholder="https://yoursite.com">
                </div>
                <div class="lc-field">
                    <label>Logo Alt Text</label>
                    <input type="text" name="logo_link_title" value="<?php echo esc_attr($s['logo_link_title']); ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- ── TAB: Colors ── -->
    <div class="lc-panel" id="lc-tab-colors">
        <div class="lc-section">
            <h2 class="lc-section-title">Background</h2>
            <div class="lc-field">
                <label>Background Type</label>
                <select name="bg_type" id="lc-bg-type">
                    <option value="color"    <?php selected($s['bg_type'],'color'); ?>>Solid Color</option>
                    <option value="gradient" <?php selected($s['bg_type'],'gradient'); ?>>Gradient</option>
                    <option value="image"    <?php selected($s['bg_type'],'image'); ?>>Image</option>
                </select>
            </div>
            <div id="lc-bg-color-wrap" <?php echo $s['bg_type'] !== 'color' ? 'style="display:none"' : ''; ?>>
                <div class="lc-field">
                    <label>Background Color</label>
                    <input type="text" name="bg_color" value="<?php echo esc_attr($s['bg_color']); ?>" class="lc-color-picker">
                </div>
            </div>
            <div id="lc-bg-gradient-wrap" <?php echo $s['bg_type'] !== 'gradient' ? 'style="display:none"' : ''; ?>>
                <div class="lc-row">
                    <div class="lc-field">
                        <label>Gradient From</label>
                        <input type="text" name="bg_gradient_from" value="<?php echo esc_attr($s['bg_gradient_from']); ?>" class="lc-color-picker">
                    </div>
                    <div class="lc-field">
                        <label>Gradient To</label>
                        <input type="text" name="bg_gradient_to" value="<?php echo esc_attr($s['bg_gradient_to']); ?>" class="lc-color-picker">
                    </div>
                    <div class="lc-field">
                        <label>Angle (deg)</label>
                        <input type="number" name="bg_gradient_angle" value="<?php echo absint($s['bg_gradient_angle']); ?>" min="0" max="360">
                    </div>
                </div>
            </div>
            <div id="lc-bg-image-wrap" <?php echo $s['bg_type'] !== 'image' ? 'style="display:none"' : ''; ?>>
                <div class="lc-field">
                    <label>Background Image</label>
                    <?php if ( ! empty( $s['bg_image_url'] ) ) : ?>
                    <div style="margin-bottom:8px;border-radius:8px;overflow:hidden;max-height:80px;">
                        <img src="<?php echo esc_url( $s['bg_image_url'] ); ?>" style="width:100%;height:80px;object-fit:cover;display:block;">
                    </div>
                    <?php endif; ?>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <input type="url" name="bg_image_url" id="lc-bg-image-url" value="<?php echo esc_url($s['bg_image_url']); ?>" placeholder="https://..." style="flex:1;">
                        <button type="button" class="lc-btn lc-btn-ghost lc-media-btn" data-target="bg_image_url">📁 Upload</button>
                        <?php if ( ! empty( $s['bg_image_url'] ) ) : ?>
                        <button type="button" class="lc-btn lc-btn-danger" onclick="document.getElementById('lc-bg-image-url').value='';this.closest('.lc-field').querySelector('img') && this.closest('.lc-field').querySelector('.lc-bg-preview') && (this.closest('.lc-field').querySelector('.lc-bg-preview').style.display='none');">✕</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="lc-section">
            <h2 class="lc-section-title">Card</h2>
            <div class="lc-row">
                <div class="lc-field">
                    <label>Card Background</label>
                    <input type="text" name="card_bg_color" value="<?php echo esc_attr($s['card_bg_color']); ?>" class="lc-color-picker">
                </div>
                <div class="lc-field">
                    <label>Card Width (px)</label>
                    <input type="number" name="card_width" value="<?php echo absint($s['card_width']); ?>" min="280" max="600">
                </div>
                <div class="lc-field">
                    <label>Border Radius (px)</label>
                    <input type="number" name="card_border_radius" value="<?php echo absint($s['card_border_radius']); ?>" min="0" max="40">
                </div>
            </div>
        </div>

        <div class="lc-section">
            <h2 class="lc-section-title">Accent & Button</h2>
            <div class="lc-row">
                <div class="lc-field">
                    <label>Accent Color</label>
                    <input type="text" name="accent_color" value="<?php echo esc_attr($s['accent_color']); ?>" class="lc-color-picker">
                </div>
                <div class="lc-field">
                    <label>Button Text Color</label>
                    <input type="text" name="button_text_color" value="<?php echo esc_attr($s['button_text_color']); ?>" class="lc-color-picker">
                </div>
                <div class="lc-field">
                    <label>Button Radius (px)</label>
                    <input type="number" name="button_radius" value="<?php echo absint($s['button_radius']); ?>" min="0" max="50">
                </div>
            </div>
            <div class="lc-field">
                <label>Button Label</label>
                <input type="text" name="button_label" value="<?php echo esc_attr($s['button_label']); ?>" placeholder="Log In">
            </div>
        </div>

        <div class="lc-section">
            <h2 class="lc-section-title">Inputs & Links</h2>
            <div class="lc-row">
                <div class="lc-field">
                    <label>Label Color</label>
                    <input type="text" name="label_color" value="<?php echo esc_attr($s['label_color']); ?>" class="lc-color-picker">
                </div>
                <div class="lc-field">
                    <label>Input Background</label>
                    <input type="text" name="input_bg_color" value="<?php echo esc_attr($s['input_bg_color']); ?>" class="lc-color-picker">
                </div>
                <div class="lc-field">
                    <label>Input Text Color</label>
                    <input type="text" name="input_text_color" value="<?php echo esc_attr($s['input_text_color']); ?>" class="lc-color-picker">
                </div>
            </div>
            <div class="lc-row">
                <div class="lc-field">
                    <label>Link Color</label>
                    <input type="text" name="link_color" value="<?php echo esc_attr($s['link_color']); ?>" class="lc-color-picker">
                </div>
                <div class="lc-field">
                    <label>Link Hover Color</label>
                    <input type="text" name="link_hover_color" value="<?php echo esc_attr($s['link_hover_color']); ?>" class="lc-color-picker">
                </div>
            </div>
        </div>
    </div>

    <!-- ── TAB: Form ── -->
    <div class="lc-panel" id="lc-tab-form">
        <div class="lc-section">
            <h2 class="lc-section-title">Form Elements</h2>
            <div class="lc-toggles">
                <?php $this->toggle( 'show_lost_password', 'Show "Lost Password" link',  '', $s ); ?>
                <?php $this->toggle( 'show_back_to_site',  'Show "Back to Site" link',   '', $s ); ?>
                <?php $this->toggle( 'show_remember_me',   'Show "Remember Me" checkbox','', $s ); ?>
                <?php $this->toggle( 'show_register_link', 'Show "Register" link',       '', $s ); ?>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title">Security</h2>
            <div class="lc-toggles">
                <?php $this->toggle( 'hide_login_errors', 'Hide specific error messages', 'Show a generic message instead of "incorrect username" or "wrong password"', $s ); ?>
            </div>
            <div class="lc-field" id="lc-error-msg-wrap" <?php echo empty($s['hide_login_errors']) ? 'style="display:none"' : ''; ?>>
                <label>Custom Error Message</label>
                <input type="text" name="generic_error_message" value="<?php echo esc_attr($s['generic_error_message']); ?>">
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title">Footer Text</h2>
            <div class="lc-field">
                <label>Custom Footer Text (HTML allowed)</label>
                <textarea name="custom_footer_text" rows="3" placeholder="© 2025 My Company. All rights reserved."><?php echo wp_kses_post($s['custom_footer_text']); ?></textarea>
            </div>
            <div class="lc-toggles">
                <?php $this->toggle( 'loginaura_badge', 'Show "Powered by LoginAura" link', 'Help us grow! Remove in Pro.', $s ); ?>
            </div>
        </div>
    </div>

    <!-- ── TAB: Redirects ── -->
    <div class="lc-panel" id="lc-tab-redirects">
        <div class="lc-section">
            <h2 class="lc-section-title">Login Redirects</h2>
            <p class="lc-section-desc">Leave blank to use WordPress default. Role-specific overrides the global redirect.</p>
            <div class="lc-field">
                <label>After Login — All Users (global fallback)</label>
                <input type="url" name="redirect_after_login" value="<?php echo esc_url($s['redirect_after_login']); ?>" placeholder="https://yoursite.com/dashboard">
            </div>
            <div class="lc-redirect-grid">
                <?php
                $loginaura_roles = [
                    'redirect_admin_role'      => '🛡️ Administrator',
                    'redirect_editor_role'     => '✏️ Editor',
                    'redirect_author_role'     => '📝 Author',
                    'redirect_subscriber_role' => '👤 Subscriber',
                ];
                foreach ( $loginaura_roles as $loginaura_role_key => $loginaura_role_label ) : ?>
                <div class="lc-field">
                    <label><?php echo esc_html( $loginaura_role_label ); ?></label>
                    <input type="url" name="<?php echo esc_attr( $loginaura_role_key ); ?>" value="<?php echo esc_url( $s[ $loginaura_role_key ] ); ?>" placeholder="Leave blank for default">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title">Logout Redirect</h2>
            <div class="lc-field">
                <label>After Logout — redirect to</label>
                <input type="url" name="redirect_after_logout" value="<?php echo esc_url($s['redirect_after_logout']); ?>" placeholder="https://yoursite.com">
            </div>
        </div>
    </div>

    <!-- ── TAB: Custom CSS ── -->
    <div class="lc-panel" id="lc-tab-css">
        <div class="lc-section">
            <h2 class="lc-section-title">Custom CSS</h2>
            <p class="lc-section-desc">This CSS is appended after all LoginAura styles — your rules win. Targets <code>wp-login.php</code> only.</p>
            <div class="lc-field">
                <textarea name="custom_css" id="lc-custom-css" rows="16" placeholder="/* Your custom CSS here */
body.login { }
.login form { }
.login input#wp-submit { }"><?php echo esc_textarea($s['custom_css']); ?></textarea>
            </div>
        </div>
    </div>

    <!-- ── TAB: Advanced ── -->
    <div class="lc-panel" id="lc-tab-advanced">
        <div class="lc-section">
            <h2 class="lc-section-title">Advanced Options</h2>
            <div class="lc-toggles">
                <?php $this->toggle( 'remove_on_uninstall', 'Delete all settings on uninstall', 'When you uninstall the plugin, all LoginAura settings will be permanently deleted.', $s ); ?>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title">Reset</h2>
            <p class="lc-section-desc">Reset all LoginAura settings back to the defaults.</p>
            <button type="button" id="lc-reset" class="lc-btn lc-btn-danger">🔄 Reset to Defaults</button>
        </div>
        <div class="lc-section lc-pro-cta-box">
            <h3>🚀 Upgrade to LoginAura Pro</h3>
            <p>Unlock premium themes, animations, Google social login, full analytics, WooCommerce integration, maintenance mode &amp; more.</p>
            <div class="lc-pro-price">$29 <span>one-time</span></div>
            <div class="lc-license-format">License format: LAUR-XXXX-XXXX-XXXX-XXXX</div>
            <div class="lc-pro-grid">
                <?php
                $loginaura_pro_features = [
                    '🎨 Premium themes & animations',
                    '📐 Two-column login layout',
                    '📊 Full login analytics',
                    '🔒 Maintenance mode',
                    '🏷️ White label mode',
                    '🔵 Google social login',
                    '🔗 Custom login URL',
                    '📝 Custom registration fields',
                    '🛒 WooCommerce integration',
                    '↪️ Advanced role redirects',
                    '📦 Import / export settings',
                    '⚡ Priority support',
                ];
                foreach ( $loginaura_pro_features as $loginaura_pro_feature ) : ?>
                <div class="lc-pro-item">✅ <?php echo esc_html( $loginaura_pro_feature ); ?></div>
                <?php endforeach; ?>
            </div>
            <a href="https://pro.afficashpay.com/" target="_blank" class="lc-btn lc-btn-pro">⭐ Get LoginAura Pro — $29 one-time</a>
        </div>
    </div>


    <!-- ── TAB: Magic Link ── -->
    <div class="lc-panel" id="lc-tab-magic-link">
        <div class="lc-section">
            <h2 class="lc-section-title">✉️ Magic Link Login</h2>
            <p class="lc-section-desc">Let users log in with a secure one-time email link — no password needed. The link expires in 10 minutes and works alongside the regular login form.</p>
            <div class="lc-toggles">
                <?php $this->toggle( 'magic_link_enabled', 'Enable Magic Link Login', 'Adds an email login button below the regular login form', $s ); ?>
            </div>
            <div class="lc-field">
                <label>Button Label</label>
                <input type="text" name="magic_link_label" value="<?php echo esc_attr( $s['magic_link_label'] ); ?>" placeholder="✉️ Email me a login link">
                <span class="lc-hint">The text shown on the magic link button on your login page.</span>
            </div>
            <div class="lc-notice" style="background:rgba(245,184,46,0.07);border:1px solid rgba(245,184,46,0.2);color:#F5B82E;padding:12px 16px;border-radius:8px;font-size:0.82rem;margin-top:8px;">
                ℹ️ Magic links are sent via WordPress's built-in mail system. Make sure your site has proper email/SMTP configured for reliable delivery.
            </div>
        </div>
    </div>

    <!-- ── TAB: Security ── -->
    <div class="lc-panel" id="lc-tab-security">
        <div class="lc-section">
            <h2 class="lc-section-title">🛡️ Login Attempt Limiter</h2>
            <p class="lc-section-desc">Protect your site from brute-force attacks. Block IPs automatically after too many failed login attempts.</p>
            <div class="lc-toggles">
                <?php $this->toggle( 'rate_limit_enabled', 'Enable Brute-Force Protection', 'Block IPs after too many failed login attempts', $s ); ?>
                <?php $this->toggle( 'rate_limit_alert_email', 'Email admin on lockout', 'Send the site admin an email when an IP gets blocked', $s ); ?>
            </div>
            <div class="lc-row">
                <div class="lc-field">
                    <label>Max Attempts Before Lockout</label>
                    <input type="number" name="rate_limit_attempts" value="<?php echo absint( $s['rate_limit_attempts'] ); ?>" min="2" max="20">
                    <span class="lc-hint">Recommended: 5 attempts</span>
                </div>
                <div class="lc-field">
                    <label>Attempt Window (minutes)</label>
                    <input type="number" name="rate_limit_window" value="<?php echo absint( $s['rate_limit_window'] ); ?>" min="5" max="60">
                    <span class="lc-hint">Track attempts within this time window</span>
                </div>
                <div class="lc-field">
                    <label>Lockout Duration (minutes)</label>
                    <input type="number" name="rate_limit_lockout" value="<?php echo absint( $s['rate_limit_lockout'] ); ?>" min="5" max="1440">
                    <span class="lc-hint">How long to block the IP (recommended: 30 min)</span>
                </div>
            </div>
        </div>
    </div>

    </form><!-- end #lc-form -->

    <!-- Sticky save bar -->
    <div class="lc-save-bar">
        <span id="lc-unsaved" style="display:none">⚠️ You have unsaved changes</span>
        <button id="lc-save-bottom" class="lc-btn lc-btn-primary">Save Settings</button>
    </div>

    <div class="lc-footer-credit">
        Built with ❤️ by <a href="https://afficashpay.com/loginaura" target="_blank" rel="noopener">LoginAura</a>
        &nbsp;·&nbsp;
        A product of <a href="https://afficashpay.com" target="_blank" rel="noopener">Veyron Holdings Group</a>
    </div>
    <!-- Plugin footer credit -->
    <div class="lc-footer-credit">
        <?php esc_html_e( 'LoginAura', 'loginaura' ); ?> &mdash;
        <?php
        printf(
            /* translators: %s: company name with link */
            esc_html__( 'Powered by %s', 'loginaura' ),
            '<a href="https://veyronholdings.com" target="_blank" rel="noopener">Veyron Holdings Group</a>'
        );
        ?>
    </div>

</div><!-- .lc-wrap -->
