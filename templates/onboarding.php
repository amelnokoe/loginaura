<?php
/**
 * Login Aura setup guide: four short steps with a live preview of the login page. Included from LoginAura_Admin::page().
 *
 * @package LoginAura
 */
defined( 'ABSPATH' ) || exit;

$s     = loginaura()->all();
$icon  = [ 'LoginAura_Icons', 'render' ];
$steps = [
    1 => __( 'Look', 'loginaura' ),
    2 => __( 'Your brand', 'loginaura' ),
    3 => __( 'Protection', 'loginaura' ),
    4 => __( 'Done', 'loginaura' ),
];
$themes = [
    'aura'    => [ __( 'Aura', 'loginaura' ),    __( 'Calm white card on a soft grey page.', 'loginaura' ) ],
    'dark'    => [ __( 'Dark', 'loginaura' ),    __( 'Dark slate page and card.', 'loginaura' ) ],
    'minimal' => [ __( 'Minimal', 'loginaura' ), __( 'Only the form, no card.', 'loginaura' ) ],
];
$swatches = [
    '#4f46e5' => __( 'Indigo', 'loginaura' ),
    '#9333ea' => __( 'Purple', 'loginaura' ),
    '#e11d48' => __( 'Rose', 'loginaura' ),
    '#059669' => __( 'Green', 'loginaura' ),
    '#d97706' => __( 'Amber', 'loginaura' ),
    '#0f172a' => __( 'Slate', 'loginaura' ),
];
$theme_now  = in_array( $s['theme'], array_keys( $themes ), true ) ? $s['theme'] : 'aura';
$accent_now = (string) $s['accent_color'];
?>
<div class="lc-wrap lc-app lc-guide" id="lc-guide">

    <header class="lc-hero"><div class="lc-hero-inner">
        <div class="lc-hero-top">
            <div class="lc-brand">
                <span class="lc-tile" aria-hidden="true"><?php $icon( 'lock', 26 ); ?></span>
                <div class="lc-hero-text">
                    <h1 class="lc-title"><?php esc_html_e( 'Set up Login Aura', 'loginaura' ); ?></h1>
                    <p class="lc-sub"><?php esc_html_e( 'Four quick steps, about two minutes. Skip anything and change it later in Settings.', 'loginaura' ); ?></p>
                </div>
            </div>
            <div class="lc-header-right">
                <button type="button" class="lc-theme-switch" data-theme-toggle aria-label="<?php esc_attr_e( 'Switch between light and dark', 'loginaura' ); ?>" title="<?php esc_attr_e( 'Switch between light and dark', 'loginaura' ); ?>"><?php $icon( 'moon', 18 ); ?><?php $icon( 'sun', 18 ); ?></button>
                <button type="button" class="lc-btn lc-btn-ghost" id="lc-guide-skip"><span><?php esc_html_e( 'Skip for now', 'loginaura' ); ?></span></button>
            </div>
        </div>
    </div></header>

    <div class="lc-navwrap">
        <div class="lc-nav lc-guide-progress">
            <p class="lc-guide-count" id="lc-guide-count" aria-live="polite"></p>
            <ol class="lc-guide-steps" aria-label="<?php esc_attr_e( 'Setup progress', 'loginaura' ); ?>">
                <?php foreach ( $steps as $n => $label ) : ?>
                    <li class="lc-guide-step" data-step="<?php echo (int) $n; ?>"><span class="lc-guide-dot"><?php echo (int) $n; ?></span><span class="lc-guide-name"><?php echo esc_html( $label ); ?></span></li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>

    <main class="lc-main lc-guide-layout">

        <div class="lc-guide-form">

            <section class="lc-section lc-guide-panel" data-step="1">
                <h2 class="lc-section-title"><?php esc_html_e( 'How should your login page look?', 'loginaura' ); ?></h2>
                <p class="lc-section-desc"><?php esc_html_e( 'Pick a style, then a colour for the button and links. The preview on the right updates as you choose.', 'loginaura' ); ?></p>
                <div class="lc-guide-themes" role="radiogroup" aria-label="<?php esc_attr_e( 'Style', 'loginaura' ); ?>">
                    <?php foreach ( $themes as $key => $t ) : ?>
                        <label class="lc-theme-card<?php echo $theme_now === $key ? ' selected' : ''; ?>">
                            <input type="radio" name="theme" value="<?php echo esc_attr( $key ); ?>" <?php checked( $theme_now, $key ); ?>>
                            <span class="lc-theme-preview lc-preview-<?php echo esc_attr( $key ); ?>" aria-hidden="true">
                                <span class="lc-preview-card"><i class="lc-preview-logo"></i><i class="lc-preview-field"></i><i class="lc-preview-field"></i><i class="lc-preview-btn"></i></span>
                            </span>
                            <span class="lc-theme-info"><strong><?php echo esc_html( $t[0] ); ?></strong><span><?php echo esc_html( $t[1] ); ?></span></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <h3 class="lc-guide-sub"><?php esc_html_e( 'Accent colour', 'loginaura' ); ?></h3>
                <div class="lc-swatches" role="radiogroup" aria-label="<?php esc_attr_e( 'Accent colour', 'loginaura' ); ?>">
                    <?php foreach ( $swatches as $hex => $name ) : ?>
                        <label class="lc-swatch" title="<?php echo esc_attr( $name ); ?>">
                            <input type="radio" name="accent" value="<?php echo esc_attr( $hex ); ?>">
                            <span class="lc-swatch-dot" style="background:<?php echo esc_attr( $hex ); ?>"></span>
                            <span class="screen-reader-text"><?php echo esc_html( $name ); ?></span>
                        </label>
                    <?php endforeach; ?>
                    <label class="lc-swatch lc-swatch-custom" title="<?php esc_attr_e( 'Your own colour', 'loginaura' ); ?>">
                        <input type="color" id="lc-accent-custom" value="<?php echo esc_attr( $accent_now ); ?>" aria-label="<?php esc_attr_e( 'Your own colour', 'loginaura' ); ?>">
                    </label>
                </div>
            </section>

            <section class="lc-section lc-guide-panel" data-step="2" hidden>
                <h2 class="lc-section-title"><?php esc_html_e( 'Add your brand', 'loginaura' ); ?></h2>
                <p class="lc-section-desc"><?php esc_html_e( 'Your logo replaces the WordPress one. Both are optional.', 'loginaura' ); ?></p>
                <div class="lc-logo-upload-area">
                    <div class="lc-logo-preview" id="lc-logo-preview">
                        <?php if ( $s['logo_url'] ) : ?>
                            <img src="<?php echo esc_url( $s['logo_url'] ); ?>" alt="<?php esc_attr_e( 'Your logo', 'loginaura' ); ?>">
                        <?php else : ?>
                            <span><?php esc_html_e( 'No logo yet', 'loginaura' ); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="lc-logo-actions">
                        <button type="button" id="lc-upload-logo" class="lc-btn lc-btn-neutral"><?php $icon( 'upload', 16 ); ?><span><?php esc_html_e( 'Choose a logo', 'loginaura' ); ?></span></button>
                        <button type="button" id="lc-remove-logo" class="lc-btn lc-btn-danger"<?php echo empty( $s['logo_url'] ) ? ' hidden' : ''; ?>><?php $icon( 'x', 16 ); ?><span><?php esc_html_e( 'Remove', 'loginaura' ); ?></span></button>
                    </div>
                    <input type="hidden" id="lc-logo-url" value="<?php echo esc_url( $s['logo_url'] ); ?>">
                </div>
                <div class="lc-field">
                    <label for="lc-tagline"><?php esc_html_e( 'Line under the logo', 'loginaura' ); ?></label>
                    <input type="text" id="lc-tagline" value="<?php echo esc_attr( $s['tagline'] ); ?>" placeholder="<?php esc_attr_e( 'Sign in to your account', 'loginaura' ); ?>" maxlength="120">
                </div>
            </section>

            <section class="lc-section lc-guide-panel" data-step="3" hidden>
                <h2 class="lc-section-title"><?php esc_html_e( 'Keep sign-in safe', 'loginaura' ); ?></h2>
                <p class="lc-section-desc"><?php esc_html_e( 'Three choices that protect your site. The first two are on because they cost your team nothing.', 'loginaura' ); ?></p>
                <div class="lc-toggles">
                    <?php
                    $rows = [
                        'hide_login_errors'  => [ __( 'Show one general message for wrong details', 'loginaura' ), __( 'Stops the page telling a stranger whether a username exists.', 'loginaura' ), true ],
                        'rate_limit_enabled' => [ __( 'Pause an address after too many wrong tries', 'loginaura' ), __( 'Five wrong tries in 15 minutes pauses that address for 30 minutes. You can change the numbers later.', 'loginaura' ), true ],
                        'magic_link_enabled' => [ __( 'Let people sign in with a link sent to their email', 'loginaura' ), __( 'No password to remember. The link works once and expires after 10 minutes.', 'loginaura' ), false ],
                    ];
                    foreach ( $rows as $key => $row ) :
                        $on = isset( $s[ $key ] ) && 'pending' !== get_option( LoginAura_Settings::ONBOARD_OPTION ) ? ! empty( $s[ $key ] ) : $row[2];
                        ?>
                        <div class="lc-toggle-row">
                            <div class="lc-toggle-info">
                                <span class="lc-toggle-label" id="lc-g-label-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $row[0] ); ?></span>
                                <span class="lc-toggle-desc"><?php echo esc_html( $row[1] ); ?></span>
                            </div>
                            <button type="button" class="lc-toggle-switch" role="switch" data-key="<?php echo esc_attr( $key ); ?>"
                                aria-checked="<?php echo $on ? 'true' : 'false'; ?>" aria-labelledby="lc-g-label-<?php echo esc_attr( $key ); ?>"><span></span></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="lc-section lc-guide-panel" data-step="4" hidden>
                <div class="lc-guide-done">
                    <span class="lc-guide-done-icon" aria-hidden="true"><?php $icon( 'check-circle', 30 ); ?></span>
                    <h2 class="lc-section-title"><?php esc_html_e( 'Your login page is ready', 'loginaura' ); ?></h2>
                    <p class="lc-section-desc"><?php esc_html_e( 'Open it in a private window to see it as your visitors do.', 'loginaura' ); ?></p>
                    <div class="lc-guide-actions">
                        <a class="lc-btn lc-btn-primary" id="lc-open-login" href="<?php echo esc_url( wp_login_url() ); ?>" target="_blank" rel="noopener"><?php $icon( 'eye', 16 ); ?><span><?php esc_html_e( 'View login page', 'loginaura' ); ?></span></a>
                        <a class="lc-btn lc-btn-neutral" href="<?php echo esc_url( admin_url( 'admin.php?page=' . LOGINAURA_SLUG ) ); ?>"><?php $icon( 'sliders', 16 ); ?><span><?php esc_html_e( 'Open all settings', 'loginaura' ); ?></span></a>
                    </div>
                </div>
                <h3 class="lc-guide-sub"><?php esc_html_e( 'Worth a look next', 'loginaura' ); ?></h3>
                <ul class="lc-guide-next">
                    <li><?php $icon( 'corner-up-right', 18 ); ?><span><strong><?php esc_html_e( 'Redirects', 'loginaura' ); ?></strong> <?php esc_html_e( 'Send each role to the right page after sign-in.', 'loginaura' ); ?></span></li>
                    <li><?php $icon( 'palette', 18 ); ?><span><strong><?php esc_html_e( 'Colours', 'loginaura' ); ?></strong> <?php esc_html_e( 'Fine-tune every colour, or use the live preview.', 'loginaura' ); ?></span></li>
                    <li><?php $icon( 'puzzle', 18 ); ?><span><strong><?php esc_html_e( 'Add-ons', 'loginaura' ); ?></strong> <?php esc_html_e( 'Paid extras, if you want more later.', 'loginaura' ); ?></span></li>
                </ul>
            </section>

            <div id="lc-error-notice" class="lc-notice lc-notice-error" role="alert" hidden><?php $icon( 'alert-triangle', 18 ); ?><span></span></div>

            <div class="lc-guide-nav">
                <button type="button" class="lc-btn lc-btn-neutral" id="lc-guide-back" hidden><span><?php esc_html_e( 'Back', 'loginaura' ); ?></span></button>
                <button type="button" class="lc-btn lc-btn-primary" id="lc-guide-next">
                    <span class="lc-btn-text"><?php esc_html_e( 'Continue', 'loginaura' ); ?></span>
                    <span class="lc-btn-loading" hidden><?php esc_html_e( 'Saving…', 'loginaura' ); ?></span>
                </button>
            </div>
        </div>

        <aside class="lc-guide-side" aria-label="<?php esc_attr_e( 'Preview of your login page', 'loginaura' ); ?>">
            <p class="lc-guide-side-title"><?php esc_html_e( 'Live preview', 'loginaura' ); ?></p>
            <div class="lc-pv" id="lc-pv">
                <div class="lc-pv-card">
                    <div class="lc-pv-logo" id="lc-pv-logo"><?php $icon( 'lock', 26 ); ?></div>
                    <p class="lc-pv-tag" id="lc-pv-tag"></p>
                    <span class="lc-pv-label"><?php esc_html_e( 'Username or email', 'loginaura' ); ?></span>
                    <span class="lc-pv-input"></span>
                    <span class="lc-pv-label"><?php esc_html_e( 'Password', 'loginaura' ); ?></span>
                    <span class="lc-pv-input"></span>
                    <span class="lc-pv-btn"><?php esc_html_e( 'Sign in', 'loginaura' ); ?></span>
                    <span class="lc-pv-magic" id="lc-pv-magic" hidden><?php esc_html_e( 'Email me a sign-in link', 'loginaura' ); ?></span>
                </div>
            </div>
        </aside>
    </main>
</div>
