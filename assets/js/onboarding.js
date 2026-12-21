/* Login Aura: setup guide */
(function ($) {
    'use strict';

    var cfg = window.LoginAura || {};
    var presets = cfg.presets || {};
    var TOTAL = 4;
    var step = 1;
    var busy = false;

    var state = {
        theme: $('input[name="theme"]:checked').val() || 'aura',
        accent_color: $('#lc-accent-custom').val() || '#4f46e5',
        logo_url: $('#lc-logo-url').val() || '',
        tagline: $('#lc-tagline').val() || '',
        hide_login_errors: switchOn('hide_login_errors'),
        rate_limit_enabled: switchOn('rate_limit_enabled'),
        magic_link_enabled: switchOn('magic_link_enabled')
    };
    var accentTouched = false; // false until the owner picks a colour: until then the theme's own accent is used

    function switchOn(key) { return $('.lc-toggle-switch[data-key="' + key + '"]').attr('aria-checked') === 'true'; }

    // ── Colour helpers (the same rules as LoginAura_Settings::accent_for_theme) ──
    function rgb(hex) {
        var m = /^#([0-9a-f]{6})$/i.exec(hex || '');
        return m ? [parseInt(m[1].substr(0, 2), 16), parseInt(m[1].substr(2, 2), 16), parseInt(m[1].substr(4, 2), 16)] : null;
    }
    function isDark(hex) { var c = rgb(hex); return !!c && (0.299 * c[0] + 0.587 * c[1] + 0.114 * c[2]) < 140; }
    function accentFor(theme, hex) {
        var c = rgb(hex);
        if (!c) { return hex; }
        if (theme === 'dark' && isDark(hex)) {
            c = c.map(function (v) { return Math.round(v + (255 - v) * 0.45); });
        }
        return '#' + c.map(function (v) { return ('0' + v.toString(16)).slice(-2); }).join('');
    }

    // ── Live preview ──
    function renderPreview() {
        var p = presets[state.theme] || presets.aura || {};
        var accent = accentTouched ? accentFor(state.theme, state.accent_color) : (p.accent_color || '#4f46e5');
        var el = document.getElementById('lc-pv');
        var set = function (k, v) { if (v) { el.style.setProperty(k, v); } };
        set('--pv-bg', p.bg_color);
        set('--pv-card', p.card_bg_color);
        set('--pv-border', p.card_border_color);
        set('--pv-label', p.label_color);
        set('--pv-input', p.input_bg_color);
        set('--pv-input-border', p.input_border_color);
        set('--pv-accent', accent);
        set('--pv-btn-text', accentTouched ? (isDark(accent) ? '#ffffff' : '#0f172a') : p.button_text_color);
        el.style.setProperty('--pv-radius', (parseInt(p.card_border_radius, 10) || 16) + 'px');
        el.classList.toggle('is-flat', state.theme === 'minimal');

        var logo = document.getElementById('lc-pv-logo');
        if (state.logo_url) {
            logo.innerHTML = '';
            var img = new Image();
            img.alt = '';
            img.src = state.logo_url;
            logo.appendChild(img);
        } else if (!logo.querySelector('svg')) {
            logo.innerHTML = logo.getAttribute('data-icon') || '';
        }
        document.getElementById('lc-pv-tag').textContent = state.tagline || cfg.default_tagline || 'Sign in to your account';
        document.getElementById('lc-pv-magic').hidden = !state.magic_link_enabled;
    }
    // Keep the lock icon so it can come back after a logo is removed.
    (function () { var l = document.getElementById('lc-pv-logo'); l.setAttribute('data-icon', l.innerHTML); })();

    // ── Step 1 ──
    $('input[name="theme"]').on('change', function () {
        state.theme = this.value;
        $('.lc-theme-card').removeClass('selected');
        $(this).closest('.lc-theme-card').addClass('selected');
        renderPreview();
    });
    function pickAccent(hex, fromCustom) {
        accentTouched = true;
        state.accent_color = hex;
        $('.lc-swatch').removeClass('selected');
        if (fromCustom) {
            $('.lc-swatch-custom').addClass('selected');
            $('input[name="accent"]').prop('checked', false);
        } else {
            $('input[name="accent"][value="' + hex + '"]').prop('checked', true).closest('.lc-swatch').addClass('selected');
        }
        renderPreview();
    }
    $('input[name="accent"]').on('change', function () { pickAccent(this.value, false); });
    $('#lc-accent-custom').on('input change', function () { pickAccent(this.value, true); });

    // ── Step 2 ──
    var frame;
    $('#lc-upload-logo').on('click', function () {
        if (!frame) {
            frame = wp.media({ title: cfg.pick_logo, button: { text: cfg.use_image }, multiple: false, library: { type: 'image' } });
            frame.on('select', function () {
                var a = frame.state().get('selection').first().toJSON();
                setLogo(a.url);
            });
        }
        frame.open();
    });
    $('#lc-remove-logo').on('click', function () { setLogo(''); });
    function setLogo(url) {
        state.logo_url = url;
        $('#lc-logo-url').val(url);
        $('#lc-logo-preview').empty().append(url ? $('<img>').attr({ src: url, alt: '' }) : $('<span>').text(cfg.logo_none));
        $('#lc-remove-logo').prop('hidden', !url);
        renderPreview();
    }
    $('#lc-tagline').on('input', function () { state.tagline = this.value; renderPreview(); });

    // ── Step 3 ──
    $('.lc-toggle-switch').on('click', function () {
        var on = $(this).attr('aria-checked') !== 'true';
        $(this).attr('aria-checked', on ? 'true' : 'false');
        state[$(this).data('key')] = on;
        renderPreview();
    });

    // ── Moving between steps ──
    function show(n) {
        step = n;
        $('.lc-guide-panel').prop('hidden', true).filter('[data-step="' + n + '"]').prop('hidden', false);
        $('.lc-guide-step').each(function () {
            var k = +$(this).data('step');
            $(this).toggleClass('is-current', k === n).toggleClass('is-done', k < n).attr('aria-current', k === n ? 'step' : 'false');
        });
        $('#lc-guide-count').text(cfg.step_of.replace('%1$d', n).replace('%2$d', TOTAL));
        $('#lc-guide-back').prop('hidden', n === 1 || n === TOTAL);
        $('#lc-guide-next').prop('hidden', n === TOTAL).find('.lc-btn-text').text(n === 3 ? cfg.finish : cfg.next);
        $('#lc-error-notice').prop('hidden', true);
        if (n === TOTAL) { $('#lc-guide-skip').prop('hidden', true); }
        var $h = $('.lc-guide-panel[data-step="' + n + '"] .lc-section-title').first().attr('tabindex', '-1');
        $h.trigger('focus');
    }

    function save() {
        if (busy) { return; }
        busy = true;
        var $b = $('#lc-guide-next').prop('disabled', true);
        $b.find('.lc-btn-text').prop('hidden', true); $b.find('.lc-btn-loading').prop('hidden', false);
        var answers = {
            theme: state.theme,
            logo_url: state.logo_url,
            tagline: state.tagline,
            hide_login_errors: state.hide_login_errors ? 1 : 0,
            rate_limit_enabled: state.rate_limit_enabled ? 1 : 0,
            magic_link_enabled: state.magic_link_enabled ? 1 : 0
        };
        if (accentTouched) { answers.accent_color = state.accent_color; }
        $.post(cfg.ajaxurl, { action: 'loginaura_guide', nonce: cfg.nonce, mode: 'save', answers: answers })
            .done(function (res) {
                if (res && res.success) { show(4); } else { fail(res && res.data && res.data.message); }
            })
            .fail(function () { fail(); })
            .always(function () {
                busy = false;
                $b.prop('disabled', false);
                $b.find('.lc-btn-text').prop('hidden', false); $b.find('.lc-btn-loading').prop('hidden', true);
            });
    }
    function fail(msg) { $('#lc-error-notice').prop('hidden', false).find('span').text(msg || cfg.error_text); }

    $('#lc-guide-next').on('click', function () { if (step < 3) { show(step + 1); } else if (step === 3) { save(); } });
    $('#lc-guide-back').on('click', function () { if (step > 1) { show(step - 1); } });
    $('#lc-guide-skip').on('click', function () {
        $.post(cfg.ajaxurl, { action: 'loginaura_guide', nonce: cfg.nonce, mode: 'skip' }).always(function () { window.location.href = cfg.settings_url; });
    });

    // Pre-select the swatch that matches the saved accent, if there is one.
    var $m = $('input[name="accent"]').filter(function () { return this.value.toLowerCase() === (state.accent_color || '').toLowerCase(); });
    if ($m.length) { $m.prop('checked', true).closest('.lc-swatch').addClass('selected'); }

    show(1);
    renderPreview();
})(jQuery);
