<?php
/**
 * Login Aura settings screen. Included from LoginAura_Admin::page(), so $this is the admin object.
 *
 * @package LoginAura
 */
defined( 'ABSPATH' ) || exit;

$s     = loginaura()->all();
$icon  = [ 'LoginAura_Icons', 'render' ];
$groups = [
    'overview' => [ __( 'Overview', 'loginaura' ), 'layout', [ 'overview' => __( 'Overview', 'loginaura' ) ] ],
    'design'   => [ __( 'Design', 'loginaura' ), 'palette', [
        'style'  => __( 'Style', 'loginaura' ),
        'brand'  => __( 'Brand', 'loginaura' ),
        'colors' => __( 'Colours', 'loginaura' ),
        'css'    => __( 'Custom CSS', 'loginaura' ),
    ] ],
    'signin'   => [ __( 'Sign-in', 'loginaura' ), 'key', [
        'form'      => __( 'Form', 'loginaura' ),
        'magic'     => __( 'Email link', 'loginaura' ),
        'redirects' => __( 'After sign-in', 'loginaura' ),
    ] ],
    'security' => [ __( 'Security', 'loginaura' ), 'shield-check', [ 'security' => __( 'Security', 'loginaura' ) ] ],
    'addons'   => [ __( 'Add-ons', 'loginaura' ), 'puzzle', [ 'addons' => __( 'Add-ons', 'loginaura' ) ] ],
    'tools'    => [ __( 'Tools', 'loginaura' ), 'wrench', [ 'tools' => __( 'Tools', 'loginaura' ) ] ],
    'whatsnew' => [ __( "What's new", 'loginaura' ), 'check-circle', [ 'changelog' => __( "What's new", 'loginaura' ) ] ],
];
// The Add-ons tab appears once an add-on is installed.
$installed_addons = LoginAura_Admin::installed_addons();
if ( ! $installed_addons && ! LoginAura_Addon_License::registered() ) {
    unset( $groups['addons'] );
}

// Plain-language summary for the Overview panel.
$theme_names = [ 'aura' => __( 'Aura', 'loginaura' ), 'dark' => __( 'Dark', 'loginaura' ), 'minimal' => __( 'Minimal', 'loginaura' ), 'custom' => __( 'Custom', 'loginaura' ) ];
$on          = static fn( $k ): bool => ! empty( $s[ $k ] );
$status      = [
    [ 'icon' => 'palette', 'label' => __( 'Style', 'loginaura' ), 'tone' => 'ok', 'go' => 'style',
      /* translators: 1: theme name, 2: accent colour code */
      'value' => sprintf( __( '%1$s theme, accent %2$s', 'loginaura' ), $theme_names[ $s['theme'] ] ?? $theme_names['custom'], strtoupper( (string) $s['accent_color'] ) ) ],
    [ 'icon' => 'image', 'label' => __( 'Logo', 'loginaura' ), 'tone' => $s['logo_url'] ? 'ok' : 'note', 'go' => 'brand',
      'value' => $s['logo_url'] ? __( 'Your logo is showing.', 'loginaura' ) : __( 'No logo yet, so the WordPress logo shows.', 'loginaura' ) ],
    [ 'icon' => 'key', 'label' => __( 'Ways to sign in', 'loginaura' ), 'tone' => 'ok', 'go' => 'magic',
      'value' => $on( 'magic_link_enabled' ) ? __( 'Password and email link.', 'loginaura' ) : __( 'Password only. The email link is off.', 'loginaura' ) ],
    [ 'icon' => 'shield-check', 'label' => __( 'Attempt limit', 'loginaura' ), 'tone' => $on( 'rate_limit_enabled' ) ? 'ok' : 'warn', 'go' => 'security',
      'value' => $on( 'rate_limit_enabled' )
          /* translators: 1: attempts, 2: minutes counted, 3: minutes paused */
          ? sprintf( __( '%1$d wrong tries in %2$d minutes pauses an address for %3$d minutes.', 'loginaura' ), (int) $s['rate_limit_attempts'], (int) $s['rate_limit_window'], (int) $s['rate_limit_lockout'] )
          : __( 'Off. Anyone can keep guessing passwords.', 'loginaura' ) ],
    [ 'icon' => 'lock', 'label' => __( 'Wrong-details message', 'loginaura' ), 'tone' => $on( 'hide_login_errors' ) ? 'ok' : 'warn', 'go' => 'security',
      'value' => $on( 'hide_login_errors' ) ? __( 'One general message, so strangers cannot tell which usernames exist.', 'loginaura' ) : __( 'Off. The page says whether the username exists.', 'loginaura' ) ],
    [ 'icon' => 'corner-up-right', 'label' => __( 'After sign-in', 'loginaura' ), 'tone' => 'ok', 'go' => 'redirects',
      'value' => $s['redirect_after_login'] ? __( 'Everyone goes to one page you chose.', 'loginaura' ) : __( 'WordPress decides, unless you set a page per role.', 'loginaura' ) ],
];
// Panels from add-ons sit in their own section of the screen, outside the main form, with their own forms.
$addon_panels = LoginAura_Addon_Panels::all();
foreach ( $addon_panels as $panel_key => $panel ) {
    if ( isset( $groups[ $panel['group'] ] ) ) {
        $groups[ $panel['group'] ][2][ $panel_key ] = $panel['label'];
    }
}
$notice   = LoginAura_Addon_Panels::take_notice();
$group_of = [];
foreach ( $groups as $group_key => $group ) {
    foreach ( $group[2] as $panel_key => $panel_label ) {
        $group_of[ $panel_key ] = $group_key;
    }
}
?>
<div class="lc-wrap lc-app">

    <header class="lc-hero"><div class="lc-hero-inner">
        <div class="lc-hero-top">
            <div class="lc-brand">
                <span class="lc-tile" aria-hidden="true"><?php $icon( 'lock', 26 ); ?></span>
                <div class="lc-hero-text">
                    <h1 class="lc-title"><?php echo esc_html( LoginAura_Admin::screen_name() ); ?> <span class="lc-version-badge">v<?php echo esc_html( LOGINAURA_VERSION ); ?></span></h1>
                    <p class="lc-sub"><?php esc_html_e( 'Make your login page look like your site.', 'loginaura' ); ?></p>
                </div>
            </div>
            <div class="lc-header-right">
                <button type="button" class="lc-theme-switch" data-theme-toggle aria-label="<?php esc_attr_e( 'Switch between light and dark', 'loginaura' ); ?>" title="<?php esc_attr_e( 'Switch between light and dark', 'loginaura' ); ?>"><?php $icon( 'moon', 18 ); ?><?php $icon( 'sun', 18 ); ?></button>
                <a href="<?php echo esc_url( wp_login_url() ); ?>" target="_blank" rel="noopener" class="lc-btn lc-btn-ghost">
                    <?php $icon( 'eye', 16 ); ?><span><?php esc_html_e( 'View login page', 'loginaura' ); ?></span>
                </a>
                <button type="button" id="lc-save" class="lc-btn lc-btn-light">
                    <span class="lc-btn-text"><?php esc_html_e( 'Save changes', 'loginaura' ); ?></span>
                    <span class="lc-btn-loading" hidden><?php esc_html_e( 'Saving…', 'loginaura' ); ?></span>
                </button>
            </div>
        </div>
    </div></header>

    <div class="lc-navwrap">
        <nav class="lc-nav" aria-label="<?php esc_attr_e( 'Login Aura', 'loginaura' ); ?>">
            <ul class="lc-nav-groups">
                <?php foreach ( $groups as $group_key => $group ) : $first = (string) array_key_first( $group[2] ); ?>
                    <li><button type="button" class="lc-nav-link<?php echo 'overview' === $group_key ? ' is-active' : ''; ?>"
                        data-group="<?php echo esc_attr( $group_key ); ?>" data-tab="<?php echo esc_attr( $first ); ?>"
                        aria-current="<?php echo 'overview' === $group_key ? 'page' : 'false'; ?>">
                        <?php $icon( $group[1], 18 ); ?><span><?php echo esc_html( $group[0] ); ?></span>
                    </button></li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>

    <main class="lc-main">
    <div class="lc-layout has-preview" id="lc-layout"><div class="lc-col">

    <?php if ( 'pending' === get_option( LoginAura_Settings::ONBOARD_OPTION ) ) : ?>
        <div class="lc-resume" id="lc-resume">
            <div class="lc-resume-text">
                <strong><?php esc_html_e( 'Finish setting up in two minutes', 'loginaura' ); ?></strong>
                <span><?php esc_html_e( 'The setup guide picks a look, adds your logo and turns on the right protection, with a live preview.', 'loginaura' ); ?></span>
            </div>
            <a class="lc-btn lc-btn-primary" href="<?php echo esc_url( LoginAura_Admin::guide_url() ); ?>"><span><?php esc_html_e( 'Open the setup guide', 'loginaura' ); ?></span></a>
        </div>
    <?php endif; ?>

    <div id="lc-saved-notice" class="lc-notice lc-notice-success" role="status" hidden>
        <?php $icon( 'check-circle', 18 ); ?><span><?php esc_html_e( 'Settings saved.', 'loginaura' ); ?></span>
    </div>
    <div id="lc-error-notice" class="lc-notice lc-notice-error" role="alert" hidden>
        <?php $icon( 'alert-triangle', 18 ); ?><span></span>
    </div>

    <?php foreach ( $groups as $group_key => $group ) : if ( count( $group[2] ) < 2 ) { continue; } ?>
        <ul class="lc-subnav" data-group="<?php echo esc_attr( $group_key ); ?>" hidden>
            <?php foreach ( $group[2] as $panel_key => $panel_label ) : ?>
                <li><button type="button" class="lc-subtab" data-tab="<?php echo esc_attr( $panel_key ); ?>"
                    aria-selected="false"><?php echo esc_html( $panel_label ); ?></button></li>
            <?php endforeach; ?>
        </ul>
    <?php endforeach; ?>

    <?php if ( $notice ) : ?>
        <div class="lc-notice lc-notice-<?php echo $notice['error'] ? 'error' : 'success'; ?>" role="<?php echo $notice['error'] ? 'alert' : 'status'; ?>">
            <?php $icon( $notice['error'] ? 'alert-triangle' : 'check-circle', 18 ); ?><span><?php echo esc_html( $notice['message'] ); ?></span>
        </div>
    <?php endif; ?>

    <form id="lc-form">

    <!-- Theme -->
    <section class="lc-panel active" id="lc-tab-overview" data-group="<?php echo esc_attr( $group_of['overview'] ); ?>">
        <div class="lc-section lc-overview">
            <h2 class="lc-section-title"><?php esc_html_e( 'Your login page', 'loginaura' ); ?></h2>
            <p class="lc-section-desc"><?php esc_html_e( 'How it looks and what protects it right now. Use Change to jump to a setting.', 'loginaura' ); ?></p>
            <ul class="lc-status">
                <?php foreach ( $status as $row ) : ?>
                    <li class="lc-status-row is-<?php echo esc_attr( $row['tone'] ); ?>">
                        <span class="lc-status-icon" aria-hidden="true"><?php $icon( $row['icon'], 18 ); ?></span>
                        <span class="lc-status-text"><strong><?php echo esc_html( $row['label'] ); ?></strong><span><?php echo esc_html( $row['value'] ); ?></span></span>
                        <button type="button" class="lc-status-go" data-go="<?php echo esc_attr( $row['go'] ); ?>"><?php esc_html_e( 'Change', 'loginaura' ); ?></button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Jump to', 'loginaura' ); ?></h2>
            <div class="lc-guide-actions lc-left">
                <a class="lc-btn lc-btn-neutral" href="<?php echo esc_url( wp_login_url() ); ?>" target="_blank" rel="noopener"><?php $icon( 'eye', 16 ); ?><span><?php esc_html_e( 'View login page', 'loginaura' ); ?></span></a>
                <a class="lc-btn lc-btn-neutral" href="<?php echo esc_url( LoginAura_Admin::guide_url() ); ?>"><?php $icon( 'sliders', 16 ); ?><span><?php esc_html_e( 'Setup guide', 'loginaura' ); ?></span></a>
            </div>
        </div>
    </section>

    <section class="lc-panel" id="lc-tab-style" data-group="<?php echo esc_attr( $group_of['style'] ); ?>" hidden>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Choose a theme', 'loginaura' ); ?></h2>
            <p class="lc-section-desc"><?php esc_html_e( 'A theme fills in the colours for you. Change anything afterwards in the other tabs.', 'loginaura' ); ?></p>
            <div class="lc-theme-grid" role="radiogroup">
                <?php
                $themes = [
                    'aura'    => [ __( 'Aura', 'loginaura' ),    __( 'A white card on a soft grey page with an indigo button. Calm and clear.', 'loginaura' ) ],
                    'dark'    => [ __( 'Dark', 'loginaura' ),    __( 'A dark slate page and card with a light indigo accent.', 'loginaura' ) ],
                    'minimal' => [ __( 'Minimal', 'loginaura' ), __( 'White, with no border or shadow. Only the form.', 'loginaura' ) ],
                    'custom'  => [ __( 'Custom', 'loginaura' ),  __( 'Keep the colours you set yourself.', 'loginaura' ) ],
                ];
                $extra_themes = LoginAura_Settings::extra_themes();
                foreach ( $extra_themes as $extra_key => $extra ) {
                    $themes = array_slice( $themes, 0, -1, true ) + [ $extra_key => [ $extra['label'], $extra['desc'] ] ] + array_slice( $themes, -1, 1, true );
                }
                foreach ( $themes as $theme_key => $theme ) :
                    $style = '';
                    if ( isset( $extra_themes[ $theme_key ] ) ) {
                        $p     = LoginAura_Settings::theme_preset( $theme_key );
                        $page  = 'gradient' === $p['bg_type']
                            ? sprintf( 'linear-gradient(135deg,%s,%s)', LoginAura_Settings::css_color( $p['bg_gradient_from'] ?? '' ), LoginAura_Settings::css_color( $p['bg_gradient_to'] ?? '' ) )
                            : LoginAura_Settings::css_color( $p['bg_color'] );
                        $style = 'background:' . $page . ';--tp-card:' . LoginAura_Settings::css_color( $p['card_bg_color'] ) . ';--tp-accent:' . LoginAura_Settings::css_color( $p['accent_color'] ) . ';--tp-field:' . LoginAura_Settings::css_color( $p['input_border_color'] );
                    }
                    ?>
                <label class="lc-theme-card<?php echo $s['theme'] === $theme_key ? ' selected' : ''; ?>">
                    <input type="radio" name="theme" value="<?php echo esc_attr( $theme_key ); ?>" <?php checked( $s['theme'], $theme_key ); ?>>
                    <span class="lc-theme-preview lc-preview-<?php echo esc_attr( $theme_key ); ?><?php echo $style ? ' lc-preview-extra' : ''; ?>" style="<?php echo esc_attr( $style ); ?>" aria-hidden="true">
                        <span class="lc-preview-card"><i class="lc-preview-logo"></i><i class="lc-preview-field"></i><i class="lc-preview-field"></i><i class="lc-preview-btn"></i></span>
                    </span>
                    <span class="lc-theme-info"><strong><?php echo esc_html( $theme[0] ); ?></strong><span><?php echo esc_html( $theme[1] ); ?></span></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Extras', 'loginaura' ); ?></h2>
            <div class="lc-toggles">
                <?php $this->toggle( 'show_grid', __( 'Grid behind the page', 'loginaura' ), __( 'A faint grid in the accent colour.', 'loginaura' ), $s ); ?>
                <?php $this->toggle( 'show_glow', __( 'Glow behind the card', 'loginaura' ), __( 'A soft round glow in the accent colour.', 'loginaura' ), $s ); ?>
                <?php $this->toggle( 'show_shimmer_line', __( 'Line across the top of the card', 'loginaura' ), __( 'A thin line in the accent colour.', 'loginaura' ), $s ); ?>
                <?php $this->toggle( 'show_badge', __( 'Label above the form', 'loginaura' ), __( 'A short label, for example “Staff sign-in”.', 'loginaura' ), $s ); ?>
            </div>
            <div class="lc-field" id="lc-badge-text-wrap"<?php echo empty( $s['show_badge'] ) ? ' hidden' : ''; ?>>
                <label for="lc-badge-text"><?php esc_html_e( 'Label text', 'loginaura' ); ?></label>
                <input type="text" id="lc-badge-text" name="badge_text" value="<?php echo esc_attr( $s['badge_text'] ); ?>" placeholder="<?php esc_attr_e( 'Staff sign-in', 'loginaura' ); ?>">
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Shape and size', 'loginaura' ); ?></h2>
            <div class="lc-row">
                <div class="lc-field"><label for="lc-card-w"><?php esc_html_e( 'Card width (px)', 'loginaura' ); ?></label>
                    <input type="number" id="lc-card-w" name="card_width" value="<?php echo absint( $s['card_width'] ); ?>" min="280" max="600"></div>
                <div class="lc-field"><label for="lc-card-r"><?php esc_html_e( 'Card corner radius (px)', 'loginaura' ); ?></label>
                    <input type="number" id="lc-card-r" name="card_border_radius" value="<?php echo absint( $s['card_border_radius'] ); ?>" min="0" max="40"></div>
                <div class="lc-field"><label for="lc-btn-r"><?php esc_html_e( 'Button corner radius (px)', 'loginaura' ); ?></label>
                    <input type="number" id="lc-btn-r" name="button_radius" value="<?php echo absint( $s['button_radius'] ); ?>" min="0" max="50"></div>
            </div>
            <div class="lc-toggles"><?php $this->toggle( 'card_shadow', __( 'Soft shadow under the card', 'loginaura' ), '', $s ); ?></div>
        </div>
    </section>

    <section class="lc-panel" id="lc-tab-brand" data-group="<?php echo esc_attr( $group_of['brand'] ); ?>" hidden>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Logo', 'loginaura' ); ?></h2>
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
                <input type="hidden" name="logo_url" id="lc-logo-url" value="<?php echo esc_url( $s['logo_url'] ); ?>">
            </div>
            <div class="lc-toggles"><?php $this->toggle( 'hide_wp_logo', __( 'Hide the WordPress logo when no logo is set', 'loginaura' ), '', $s ); ?></div>
            <div class="lc-row">
                <div class="lc-field"><label for="lc-logo-w"><?php esc_html_e( 'Logo width (px)', 'loginaura' ); ?></label>
                    <input type="number" id="lc-logo-w" name="logo_width" value="<?php echo absint( $s['logo_width'] ); ?>" min="40" max="400"></div>
                <div class="lc-field"><label for="lc-logo-h"><?php esc_html_e( 'Logo height (px)', 'loginaura' ); ?></label>
                    <input type="number" id="lc-logo-h" name="logo_height" value="<?php echo absint( $s['logo_height'] ); ?>" min="20" max="200"></div>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Text', 'loginaura' ); ?></h2>
            <div class="lc-field"><label for="lc-page-title"><?php esc_html_e( 'Browser tab title', 'loginaura' ); ?></label>
                <input type="text" id="lc-page-title" name="page_title" value="<?php echo esc_attr( $s['page_title'] ); ?>"></div>
            <div class="lc-field"><label for="lc-tagline"><?php esc_html_e( 'Line under the logo', 'loginaura' ); ?></label>
                <input type="text" id="lc-tagline" name="tagline" value="<?php echo esc_attr( $s['tagline'] ); ?>" placeholder="<?php esc_attr_e( 'Sign in to your account', 'loginaura' ); ?>"></div>
            <div class="lc-row">
                <div class="lc-field"><label for="lc-logo-link"><?php esc_html_e( 'Logo links to', 'loginaura' ); ?></label>
                    <input type="url" id="lc-logo-link" name="logo_link_url" value="<?php echo esc_url( $s['logo_link_url'] ); ?>" placeholder="https://"></div>
                <div class="lc-field"><label for="lc-logo-alt"><?php esc_html_e( 'Logo text for screen readers', 'loginaura' ); ?></label>
                    <input type="text" id="lc-logo-alt" name="logo_link_title" value="<?php echo esc_attr( $s['logo_link_title'] ); ?>"></div>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Footer', 'loginaura' ); ?></h2>
            <div class="lc-field"><label for="lc-footer-text"><?php esc_html_e( 'Footer text (basic HTML allowed)', 'loginaura' ); ?></label>
                <textarea id="lc-footer-text" name="custom_footer_text" rows="3"><?php echo esc_textarea( $s['custom_footer_text'] ); ?></textarea></div>
            <div class="lc-toggles">
                <?php $this->toggle( 'loginaura_badge', __( 'Show a “Login page by Login Aura” link', 'loginaura' ), __( 'Off by default. Switch it on if you would like to say thanks.', 'loginaura' ), $s ); ?>
            </div>
        </div>
    </section>

    <section class="lc-panel" id="lc-tab-colors" data-group="<?php echo esc_attr( $group_of['colors'] ); ?>" hidden>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Background', 'loginaura' ); ?></h2>
            <div class="lc-field"><label for="lc-bg-type"><?php esc_html_e( 'Type', 'loginaura' ); ?></label>
                <select name="bg_type" id="lc-bg-type">
                    <option value="color" <?php selected( $s['bg_type'], 'color' ); ?>><?php esc_html_e( 'Plain colour', 'loginaura' ); ?></option>
                    <option value="gradient" <?php selected( $s['bg_type'], 'gradient' ); ?>><?php esc_html_e( 'Gradient', 'loginaura' ); ?></option>
                    <option value="image" <?php selected( $s['bg_type'], 'image' ); ?>><?php esc_html_e( 'Image', 'loginaura' ); ?></option>
                </select></div>
            <div id="lc-bg-color-wrap"<?php echo 'color' !== $s['bg_type'] ? ' hidden' : ''; ?>>
                <div class="lc-field"><label><?php esc_html_e( 'Colour', 'loginaura' ); ?></label>
                    <input type="text" name="bg_color" value="<?php echo esc_attr( $s['bg_color'] ); ?>" class="lc-color-picker"></div>
            </div>
            <div id="lc-bg-gradient-wrap"<?php echo 'gradient' !== $s['bg_type'] ? ' hidden' : ''; ?>>
                <div class="lc-row">
                    <div class="lc-field"><label><?php esc_html_e( 'From', 'loginaura' ); ?></label>
                        <input type="text" name="bg_gradient_from" value="<?php echo esc_attr( $s['bg_gradient_from'] ); ?>" class="lc-color-picker"></div>
                    <div class="lc-field"><label><?php esc_html_e( 'To', 'loginaura' ); ?></label>
                        <input type="text" name="bg_gradient_to" value="<?php echo esc_attr( $s['bg_gradient_to'] ); ?>" class="lc-color-picker"></div>
                    <div class="lc-field"><label for="lc-angle"><?php esc_html_e( 'Angle (degrees)', 'loginaura' ); ?></label>
                        <input type="number" id="lc-angle" name="bg_gradient_angle" value="<?php echo absint( $s['bg_gradient_angle'] ); ?>" min="0" max="360"></div>
                </div>
            </div>
            <div id="lc-bg-image-wrap"<?php echo 'image' !== $s['bg_type'] ? ' hidden' : ''; ?>>
                <div class="lc-field"><label for="lc-bg-image-url"><?php esc_html_e( 'Image', 'loginaura' ); ?></label>
                    <div class="lc-inline">
                        <input type="url" name="bg_image_url" id="lc-bg-image-url" value="<?php echo esc_url( $s['bg_image_url'] ); ?>" placeholder="https://">
                        <button type="button" class="lc-btn lc-btn-neutral lc-media-btn" data-target="bg_image_url"><?php $icon( 'upload', 16 ); ?><span><?php esc_html_e( 'Choose', 'loginaura' ); ?></span></button>
                    </div></div>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Card', 'loginaura' ); ?></h2>
            <div class="lc-row">
                <div class="lc-field"><label><?php esc_html_e( 'Card colour', 'loginaura' ); ?></label>
                    <input type="text" name="card_bg_color" value="<?php echo esc_attr( $s['card_bg_color'] ); ?>" class="lc-color-picker"></div>
                <div class="lc-field"><label for="lc-card-border"><?php esc_html_e( 'Border colour', 'loginaura' ); ?></label>
                    <input type="text" id="lc-card-border" name="card_border_color" value="<?php echo esc_attr( $s['card_border_color'] ); ?>" placeholder="#e2e8f0">
                    <span class="lc-hint"><?php esc_html_e( 'A hex code, rgb() or rgba() value, or “transparent”.', 'loginaura' ); ?></span></div>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Accent and button', 'loginaura' ); ?></h2>
            <div class="lc-row">
                <div class="lc-field"><label><?php esc_html_e( 'Accent colour', 'loginaura' ); ?></label>
                    <input type="text" name="accent_color" value="<?php echo esc_attr( $s['accent_color'] ); ?>" class="lc-color-picker"></div>
                <div class="lc-field"><label><?php esc_html_e( 'Button text colour', 'loginaura' ); ?></label>
                    <input type="text" name="button_text_color" value="<?php echo esc_attr( $s['button_text_color'] ); ?>" class="lc-color-picker"></div>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Fields and links', 'loginaura' ); ?></h2>
            <div class="lc-row">
                <div class="lc-field"><label><?php esc_html_e( 'Label colour', 'loginaura' ); ?></label>
                    <input type="text" name="label_color" value="<?php echo esc_attr( $s['label_color'] ); ?>" class="lc-color-picker"></div>
                <div class="lc-field"><label><?php esc_html_e( 'Field background', 'loginaura' ); ?></label>
                    <input type="text" name="input_bg_color" value="<?php echo esc_attr( $s['input_bg_color'] ); ?>" class="lc-color-picker"></div>
                <div class="lc-field"><label><?php esc_html_e( 'Field text colour', 'loginaura' ); ?></label>
                    <input type="text" name="input_text_color" value="<?php echo esc_attr( $s['input_text_color'] ); ?>" class="lc-color-picker"></div>
            </div>
            <div class="lc-row">
                <div class="lc-field"><label for="lc-input-border"><?php esc_html_e( 'Field border colour', 'loginaura' ); ?></label>
                    <input type="text" id="lc-input-border" name="input_border_color" value="<?php echo esc_attr( $s['input_border_color'] ); ?>" placeholder="#8391a6"></div>
                <div class="lc-field"><label><?php esc_html_e( 'Link colour', 'loginaura' ); ?></label>
                    <input type="text" name="link_color" value="<?php echo esc_attr( $s['link_color'] ); ?>" class="lc-color-picker"></div>
                <div class="lc-field"><label><?php esc_html_e( 'Link hover colour', 'loginaura' ); ?></label>
                    <input type="text" name="link_hover_color" value="<?php echo esc_attr( $s['link_hover_color'] ); ?>" class="lc-color-picker"></div>
            </div>
        </div>
    </section>

    <section class="lc-panel" id="lc-tab-css" data-group="<?php echo esc_attr( $group_of['css'] ); ?>" hidden>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Custom CSS', 'loginaura' ); ?></h2>
            <p class="lc-section-desc"><?php esc_html_e( 'Added after Login Aura’s own styles, on the login page only, so your rules win.', 'loginaura' ); ?></p>
            <div class="lc-field"><label class="screen-reader-text" for="lc-custom-css"><?php esc_html_e( 'Custom CSS', 'loginaura' ); ?></label>
                <textarea name="custom_css" id="lc-custom-css" rows="14" spellcheck="false" placeholder="/* body.login { } */"><?php echo esc_textarea( $s['custom_css'] ); ?></textarea></div>
        </div>
    </section>

    <section class="lc-panel" id="lc-tab-form" data-group="<?php echo esc_attr( $group_of['form'] ); ?>" hidden>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'What the form shows', 'loginaura' ); ?></h2>
            <p class="lc-section-desc"><?php esc_html_e( 'These hide the link on the page. They do not turn the feature off: registration, for example, is controlled in Settings > General.', 'loginaura' ); ?></p>
            <div class="lc-toggles">
                <?php $this->toggle( 'show_lost_password', __( 'Lost password link', 'loginaura' ), '', $s ); ?>
                <?php $this->toggle( 'show_back_to_site', __( 'Link back to the site', 'loginaura' ), '', $s ); ?>
                <?php $this->toggle( 'show_remember_me', __( 'Remember me checkbox', 'loginaura' ), '', $s ); ?>
                <?php $this->toggle( 'show_register_link', __( 'Register link', 'loginaura' ), '', $s ); ?>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Button wording', 'loginaura' ); ?></h2>
            <div class="lc-field"><label for="lc-btn-label"><?php esc_html_e( 'Sign-in button says', 'loginaura' ); ?></label>
                <input type="text" id="lc-btn-label" name="button_label" value="<?php echo esc_attr( $s['button_label'] ); ?>" placeholder="<?php esc_attr_e( 'Leave blank for the WordPress wording', 'loginaura' ); ?>"></div>
        </div>
    </section>

    <section class="lc-panel" id="lc-tab-magic" data-group="<?php echo esc_attr( $group_of['magic'] ); ?>" hidden>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Sign in with an email link', 'loginaura' ); ?></h2>
            <p class="lc-section-desc"><?php esc_html_e( 'People can ask for a one-time link instead of typing a password. The link works once and expires after 10 minutes. The page gives the same answer whether or not the address has an account, and requests are limited so the form cannot be used to flood an inbox.', 'loginaura' ); ?></p>
            <div class="lc-toggles"><?php $this->toggle( 'magic_link_enabled', __( 'Turn on sign-in by email link', 'loginaura' ), __( 'Adds a button under the login form.', 'loginaura' ), $s ); ?></div>
            <div class="lc-field"><label for="lc-magic-label"><?php esc_html_e( 'Button wording', 'loginaura' ); ?></label>
                <input type="text" id="lc-magic-label" name="magic_link_label" value="<?php echo esc_attr( $s['magic_link_label'] ); ?>" placeholder="<?php esc_attr_e( 'Email me a login link', 'loginaura' ); ?>"></div>
            <div class="lc-notice lc-notice-info"><?php $icon( 'info', 18 ); ?><span><?php esc_html_e( 'Links are sent with WordPress’s own mail. If your site does not deliver email reliably, set up SMTP first. A link signs in without a password, so a two-step sign-in plugin will not ask for its code.', 'loginaura' ); ?></span></div>
        </div>
    </section>

    <section class="lc-panel" id="lc-tab-redirects" data-group="<?php echo esc_attr( $group_of['redirects'] ); ?>" hidden>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'After login', 'loginaura' ); ?></h2>
            <p class="lc-section-desc"><?php esc_html_e( 'Leave a box empty to use the WordPress default. A role’s page wins over the page for everyone. If someone was sent to the login page from a link, they go back to that link instead.', 'loginaura' ); ?></p>
            <div class="lc-field"><label for="lc-redirect-all"><?php esc_html_e( 'Everyone', 'loginaura' ); ?></label>
                <input type="url" id="lc-redirect-all" name="redirect_after_login" value="<?php echo esc_url( $s['redirect_after_login'] ); ?>" placeholder="https://yoursite.com/account"></div>
            <div class="lc-redirect-grid">
                <?php foreach ( wp_roles()->get_names() as $role_key => $role_name ) : ?>
                    <div class="lc-field">
                        <label for="lc-role-<?php echo esc_attr( $role_key ); ?>"><?php echo esc_html( translate_user_role( $role_name ) ); ?></label>
                        <input type="url" id="lc-role-<?php echo esc_attr( $role_key ); ?>" name="redirect_role_<?php echo esc_attr( $role_key ); ?>"
                            value="<?php echo esc_url( $s[ 'redirect_role_' . $role_key ] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'WordPress default', 'loginaura' ); ?>">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'After logout', 'loginaura' ); ?></h2>
            <div class="lc-field"><label for="lc-redirect-out"><?php esc_html_e( 'Go to', 'loginaura' ); ?></label>
                <input type="url" id="lc-redirect-out" name="redirect_after_logout" value="<?php echo esc_url( $s['redirect_after_logout'] ); ?>" placeholder="https://yoursite.com"></div>
            <p class="lc-hint"><?php esc_html_e( 'WordPress only follows redirects to this site unless another address is allowed with the allowed_redirect_hosts filter.', 'loginaura' ); ?></p>
        </div>
    </section>
    </section>

    <section class="lc-panel" id="lc-tab-security" data-group="<?php echo esc_attr( $group_of['security'] ); ?>" hidden>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Wrong details', 'loginaura' ); ?></h2>
            <div class="lc-toggles">
                <?php $this->toggle( 'hide_login_errors', __( 'Use one general message for wrong details', 'loginaura' ), __( 'Stops the page saying whether the username or the password was wrong, and whether an account exists.', 'loginaura' ), $s ); ?>
            </div>
            <div class="lc-field" id="lc-error-msg-wrap"<?php echo empty( $s['hide_login_errors'] ) ? ' hidden' : ''; ?>>
                <label for="lc-generic-error"><?php esc_html_e( 'Message', 'loginaura' ); ?></label>
                <input type="text" id="lc-generic-error" name="generic_error_message" value="<?php echo esc_attr( $s['generic_error_message'] ); ?>">
            </div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Limit failed sign-ins', 'loginaura' ); ?></h2>
            <p class="lc-section-desc"><?php esc_html_e( 'After too many wrong attempts from one address, sign-in from that address is paused for a while.', 'loginaura' ); ?></p>
            <div class="lc-toggles">
                <?php $this->toggle( 'rate_limit_enabled', __( 'Turn on the limit', 'loginaura' ), '', $s ); ?>
                <?php $this->toggle( 'rate_limit_alert_email', __( 'Email the site admin when an address is paused', 'loginaura' ), '', $s ); ?>
            </div>
            <div class="lc-row">
                <div class="lc-field"><label for="lc-rl-attempts"><?php esc_html_e( 'Attempts allowed', 'loginaura' ); ?></label>
                    <input type="number" id="lc-rl-attempts" name="rate_limit_attempts" value="<?php echo absint( $s['rate_limit_attempts'] ); ?>" min="2" max="20">
                    <span class="lc-hint"><?php esc_html_e( 'Between 2 and 20. 5 is a good start.', 'loginaura' ); ?></span></div>
                <div class="lc-field"><label for="lc-rl-window"><?php esc_html_e( 'Counted over (minutes)', 'loginaura' ); ?></label>
                    <input type="number" id="lc-rl-window" name="rate_limit_window" value="<?php echo absint( $s['rate_limit_window'] ); ?>" min="5" max="60"></div>
                <div class="lc-field"><label for="lc-rl-lock"><?php esc_html_e( 'Paused for (minutes)', 'loginaura' ); ?></label>
                    <input type="number" id="lc-rl-lock" name="rate_limit_lockout" value="<?php echo absint( $s['rate_limit_lockout'] ); ?>" min="5" max="1440"></div>
            </div>
        </div>
        <div class="lc-section">
            <details class="lc-details"<?php echo ! empty( $s['trusted_proxy_header'] ) ? ' open' : ''; ?>>
                <summary><?php esc_html_e( 'Behind a proxy or CDN?', 'loginaura' ); ?></summary>
            <div class="lc-field"><label for="lc-proxy"><?php esc_html_e( 'Visitor address comes from', 'loginaura' ); ?></label>
                <select id="lc-proxy" name="trusted_proxy_header">
                    <option value=""><?php esc_html_e( 'The connection itself (right for most sites)', 'loginaura' ); ?></option>
                    <?php foreach ( LoginAura_Rate_Limit::PROXY_HEADERS as $header => $header_label ) : ?>
                        <option value="<?php echo esc_attr( $header ); ?>" <?php selected( $s['trusted_proxy_header'], $header ); ?>><?php echo esc_html( $header_label ); ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="lc-hint"><?php esc_html_e( 'Choose a header only if your site sits behind a proxy or CDN that sets it. Anyone can send these headers themselves, so never choose one your host does not set.', 'loginaura' ); ?></span></div>
            </details>
        </div>
    </section>

    <?php if ( isset( $groups['addons'] ) ) : ?>
    <section class="lc-panel lc-no-save" id="lc-tab-addons" data-group="<?php echo esc_attr( $group_of['addons'] ); ?>" hidden>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Add-ons', 'loginaura' ); ?></h2>
            <p class="lc-section-desc"><?php esc_html_e( 'Add-ons are separate plugins that build on Login Aura. Each one has its own licence key. Login Aura itself is free and needs no key.', 'loginaura' ); ?></p>
            <?php
            $addons = LoginAura_Addon_License::registered();
            ?>
            <?php if ( $installed_addons ) : ?><div class="lc-addon-grid"><?php endif; ?>
            <?php
            foreach ( $installed_addons as $addon_file => $plugin ) :
                $network = is_multisite() && is_plugin_active_for_network( $addon_file );
                $active  = is_plugin_active( $addon_file );
                $verb    = $active ? 'deactivate' : 'activate';
                ?>
                <div class="lc-addon">
                    <div class="lc-addon-head">
                        <span><strong><?php echo esc_html( $plugin['Name'] ); ?></strong> <span class="lc-hint"><?php echo esc_html( $plugin['Version'] ); ?></span></span>
                        <span class="lc-pill lc-pill-<?php echo $active ? 'active' : 'off'; ?>"><?php echo $network ? esc_html__( 'Network active', 'loginaura' ) : ( $active ? esc_html__( 'Active', 'loginaura' ) : esc_html__( 'Inactive', 'loginaura' ) ); ?></span>
                    </div>
                    <?php if ( ! $network && current_user_can( $verb . '_plugin', $addon_file ) ) : ?>
                        <a class="lc-btn lc-btn-neutral" href="<?php echo esc_url( wp_nonce_url( admin_url( 'plugins.php?action=' . $verb . '&plugin=' . rawurlencode( $addon_file ) ), $verb . '-plugin_' . $addon_file ) ); ?>"><?php echo $active ? esc_html__( 'Deactivate', 'loginaura' ) : esc_html__( 'Activate', 'loginaura' ); ?></a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if ( $installed_addons ) : ?></div><?php endif; ?>
            <?php if ( $addons ) : ?>
                <h3 class="lc-guide-sub"><?php esc_html_e( 'Licences', 'loginaura' ); ?></h3>
            <?php endif; ?>
            <?php foreach ( $addons as $addon_slug => $addon ) :
                $client  = LoginAura_Addon_License::client( $addon_slug );
                $status  = $client ? (array) $client->status() : [];
                $keyword = LoginAura_Addon_License::status_of( $addon_slug );
                $error   = isset( $_GET['ksnlc_error'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['ksnlc_error'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
                ?>
                <div class="lc-addon">
                    <div class="lc-addon-head">
                        <strong><?php echo esc_html( $addon['name'] ); ?></strong>
                        <span class="lc-pill lc-pill-<?php echo esc_attr( $keyword ); ?>"><?php echo esc_html( LoginAura_Addon_License::status_label( $keyword ) ); ?></span>
                    </div>
                    <?php if ( $error ) : ?><p class="lc-addon-error"><?php echo esc_html( $error ); ?></p><?php endif; ?>
                    <?php if ( ! empty( $status['expires_at'] ) ) : ?>
                        <p class="lc-hint"><?php
                            /* translators: %s: date */
                            printf( esc_html__( 'Renews or expires on %s.', 'loginaura' ), esc_html( wp_date( get_option( 'date_format' ), (int) strtotime( (string) $status['expires_at'] ) ) ) );
                        ?></p>
                    <?php endif; ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lc-inline">
                        <?php wp_nonce_field( 'ksnlc_' . $addon['product'] ); ?>
                        <input type="hidden" name="action" value="ksnlc_<?php echo esc_attr( $addon['product'] ); ?>">
                        <?php if ( ! empty( $status['has_key'] ) ) : ?>
                            <button class="lc-btn lc-btn-neutral" name="op" value="check"><?php esc_html_e( 'Check now', 'loginaura' ); ?></button>
                            <button class="lc-btn lc-btn-danger" name="op" value="deactivate"><?php esc_html_e( 'Deactivate on this site', 'loginaura' ); ?></button>
                        <?php else : ?>
                            <input type="text" name="license_key" autocomplete="off" placeholder="KSN-XXXXX-XXXXX-XXXXX-XXXXX" aria-label="<?php esc_attr_e( 'Licence key', 'loginaura' ); ?>">
                            <button class="lc-btn lc-btn-primary" name="op" value="activate"><?php $icon( 'key', 16 ); ?><span><?php esc_html_e( 'Activate', 'loginaura' ); ?></span></button>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="lc-panel" id="lc-tab-tools" data-group="<?php echo esc_attr( $group_of['tools'] ); ?>" hidden>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Setup guide', 'loginaura' ); ?></h2>
            <p class="lc-section-desc"><?php esc_html_e( 'Run the four-step guide again. It only changes what you choose in it.', 'loginaura' ); ?></p>
            <a class="lc-btn lc-btn-neutral" href="<?php echo esc_url( LoginAura_Admin::guide_url() ); ?>"><?php $icon( 'sliders', 16 ); ?><span><?php esc_html_e( 'Open the setup guide', 'loginaura' ); ?></span></a>
        </div>
        <?php if ( aura_family_has( 'booking-aura' ) ) : ?>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Aura plugins', 'loginaura' ); ?></h2>
            <div class="lc-toggles"><?php $this->toggle( 'bridge_booking_aura', __( 'Link to the booking page on the login page', 'loginaura' ), __( 'For customers who came to book and do not need to sign in. Uses Booking Aura.', 'loginaura' ), $s ); ?></div>
        </div>
        <?php endif; ?>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Uninstall', 'loginaura' ); ?></h2>
            <div class="lc-toggles"><?php $this->toggle( 'remove_on_uninstall', __( 'Delete all data on uninstall', 'loginaura' ), __( 'When you delete the plugin, this also removes its settings, sign-in attempt counts and unused email links. Off keeps them. Deactivating never removes anything.', 'loginaura' ), $s ); ?></div>
        </div>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php esc_html_e( 'Reset', 'loginaura' ); ?></h2>
            <p class="lc-section-desc"><?php esc_html_e( 'Put every setting back to the Aura defaults.', 'loginaura' ); ?></p>
            <button type="button" id="lc-reset" class="lc-btn lc-btn-danger"><?php $icon( 'refresh-cw', 16 ); ?><span><?php esc_html_e( 'Reset to defaults', 'loginaura' ); ?></span></button>
        </div>
    </section>

    <section class="lc-panel lc-no-save" id="lc-tab-changelog" data-group="<?php echo esc_attr( $group_of['changelog'] ); ?>" hidden>
        <?php foreach ( LoginAura_Changelog::releases() as $version => $lines ) : ?>
        <div class="lc-section">
            <h2 class="lc-section-title"><?php echo esc_html( sprintf( /* translators: %s: version number */ __( 'Version %s', 'loginaura' ), $version ) ); ?></h2>
            <ul class="lc-changes">
                <?php foreach ( $lines as $line ) : ?>
                <li><?php echo esc_html( $line ); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endforeach; ?>
        <div class="lc-section">
            <p class="lc-section-desc"><?php esc_html_e( 'The full details of every release are on the Login Aura page on our website.', 'loginaura' ); ?></p>
            <a class="lc-btn lc-btn-neutral" href="<?php echo esc_url( LoginAura_Changelog::URL ); ?>" target="_blank" rel="noopener"><?php $icon( 'eye', 16 ); ?><span><?php esc_html_e( 'Read the full details', 'loginaura' ); ?></span></a>
        </div>
    </section>

    </form>

    <?php foreach ( $addon_panels as $panel_key => $panel ) : if ( ! isset( $group_of[ $panel_key ] ) ) { continue; } ?>
        <section class="lc-panel lc-addon-panel" id="lc-tab-<?php echo esc_attr( $panel_key ); ?>" data-group="<?php echo esc_attr( $group_of[ $panel_key ] ); ?>" hidden>
            <?php call_user_func( $panel['render'] ); ?>
        </section>
    <?php endforeach; ?>

    </div>
    <aside class="lc-side" id="lc-side" aria-label="<?php esc_attr_e( 'Live preview of your login page', 'loginaura' ); ?>">
        <div class="lc-side-head">
            <p class="lc-guide-side-title"><?php esc_html_e( 'Live preview', 'loginaura' ); ?></p>
            <div class="lc-views" role="group" aria-label="<?php esc_attr_e( 'Screen size', 'loginaura' ); ?>">
                <button type="button" class="lc-view is-on" data-view="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'loginaura' ); ?></button>
                <button type="button" class="lc-view" data-view="phone" aria-pressed="false"><?php esc_html_e( 'Phone', 'loginaura' ); ?></button>
            </div>
        </div>
        <div class="lc-frame-wrap" id="lc-frame-wrap" aria-busy="true">
            <iframe class="lc-frame is-on" id="lc-frame-a" title="<?php esc_attr_e( 'Your login page, with your changes', 'loginaura' ); ?>" tabindex="-1" loading="eager"></iframe>
            <iframe class="lc-frame" id="lc-frame-b" title="" aria-hidden="true" tabindex="-1" loading="eager"></iframe>
            <p class="lc-frame-msg" id="lc-frame-msg" hidden><?php esc_html_e( 'The preview could not load.', 'loginaura' ); ?></p>
        </div>
        <p class="lc-hint"><?php esc_html_e( 'This is your real login page with your unsaved changes. Nothing changes for visitors until you save.', 'loginaura' ); ?>
            <a href="<?php echo esc_url( wp_login_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open the saved page', 'loginaura' ); ?></a></p>
    </aside>
    </div>

    <?php if ( apply_filters( 'loginaura_show_maker_credit', true ) ) : ?>
    <p class="lc-footer-credit">
        <?php esc_html_e( 'Login Aura, a product of', 'loginaura' ); ?>
        <a href="https://afficashpay.com" target="_blank" rel="noopener">Veyron Holdings Group</a>
    </p>
    <?php endif; ?>
    </main>

    <div class="lc-save-bar">
        <span id="lc-unsaved" hidden><?php $icon( 'info', 16 ); ?><span><?php esc_html_e( 'You have unsaved changes.', 'loginaura' ); ?></span></span>
        <button type="button" id="lc-save-bottom" class="lc-btn lc-btn-primary">
            <span class="lc-btn-text"><?php esc_html_e( 'Save changes', 'loginaura' ); ?></span>
            <span class="lc-btn-loading" hidden><?php esc_html_e( 'Saving…', 'loginaura' ); ?></span>
        </button>
    </div>

</div>
