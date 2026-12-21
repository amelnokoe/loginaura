/* Login Aura: settings screen */
(function ($) {
    'use strict';

    var cfg = window.LoginAura || {};
    var $form = $('#lc-form');
    var programmatic = false; // true while a theme fills the fields in

    function markUnsaved() { $('#lc-unsaved').prop('hidden', false); }

    $form.on('submit', function (e) { e.preventDefault(); });

    // ── Navigation: groups in the bar, panels in the pills ──
    function openTab(tab) {
        var $panel = $('#lc-tab-' + tab);
        if (!$panel.length) { return; }
        var group = $panel.data('group');
        $('.lc-panel').removeClass('active').prop('hidden', true);
        $panel.addClass('active').prop('hidden', false);
        $('.lc-nav-link').removeClass('is-active').attr('aria-current', 'false');
        $('.lc-nav-link[data-group="' + group + '"]').addClass('is-active').attr('aria-current', 'page');
        $('.lc-subnav').prop('hidden', true);
        $('.lc-subnav[data-group="' + group + '"]').prop('hidden', false);
        $('.lc-subtab').removeClass('active').attr('aria-selected', 'false');
        $('.lc-subtab[data-tab="' + tab + '"]').addClass('active').attr('aria-selected', 'true');
    }
    var lastTab = {}; // remember the panel last open in each group
    $('.lc-nav-link').on('click', function () {
        var group = $(this).data('group');
        openTab(lastTab[group] || $(this).data('tab'));
    });
    $('.lc-subtab').on('click', function () {
        var tab = $(this).data('tab');
        lastTab[$('#lc-tab-' + tab).data('group')] = tab;
        openTab(tab);
    });

    // ── Colour pickers ──
    function pickerChanged() {
        markUnsaved();
        if (!programmatic) { selectTheme('custom'); }
    }
    $('.lc-color-picker').wpColorPicker({ change: pickerChanged, clear: pickerChanged });

    // ── Themes fill in their values ──
    function selectTheme(theme) {
        $('.lc-theme-card').removeClass('selected');
        $('input[name="theme"][value="' + theme + '"]').prop('checked', true).closest('.lc-theme-card').addClass('selected');
    }

    function setField(name, value) {
        var $f = $form.find('[name="' + name + '"]').first();
        if (!$f.length) { return; }
        if ($f.hasClass('lc-color-picker')) {
            $f.wpColorPicker('color', String(value));
        } else if ($f.attr('type') === 'hidden') {
            // A switch: the hidden input sits inside its button.
            var on = value === true || value === '1' || value === 1;
            $f.val(on ? '1' : '0');
            $f.closest('.lc-toggle-switch').toggleClass('on', on).attr('aria-checked', on ? 'true' : 'false');
        } else {
            $f.val(value);
        }
    }

    $('input[name="theme"]').on('change', function () {
        var theme = $(this).val();
        selectTheme(theme);
        var preset = (cfg.presets || {})[theme];
        if (preset) {
            programmatic = true;
            $.each(preset, function (key, value) { setField(key, value); });
            programmatic = false;
            syncConditionals();
        }
        markUnsaved();
    });

    // ── Switches ──
    $(document).on('click', '.lc-toggle-switch', function () {
        var $t = $(this), on = !$t.hasClass('on');
        $t.toggleClass('on', on).attr('aria-checked', on ? 'true' : 'false');
        $t.find('input[type="hidden"]').val(on ? '1' : '0');
        syncConditionals();
        markUnsaved();
    });

    // ── Fields that only apply sometimes ──
    function isOn(key) { return $form.find('input[name="' + key + '"]').val() === '1'; }
    function syncConditionals() {
        $('#lc-badge-text-wrap').prop('hidden', !isOn('show_badge'));
        $('#lc-error-msg-wrap').prop('hidden', !isOn('hide_login_errors'));
    }
    $('#lc-bg-type').on('change', function () {
        var val = $(this).val();
        $('#lc-bg-color-wrap').prop('hidden', val !== 'color');
        $('#lc-bg-gradient-wrap').prop('hidden', val !== 'gradient');
        $('#lc-bg-image-wrap').prop('hidden', val !== 'image');
    });

    // Typing in a colour-ish field outside a theme switch means the look is now the person's own.
    $form.on('input change', 'input:not([type="radio"]):not([type="hidden"]), textarea, select', function () {
        markUnsaved();
        var name = $(this).attr('name') || '';
        if (!programmatic && /^(card_border_color|input_border_color|bg_gradient_)/.test(name)) { selectTheme('custom'); }
    });

    // ── Logo and image pickers ──
    var logoFrame;
    $('#lc-upload-logo').on('click', function (e) {
        e.preventDefault();
        if (!logoFrame) {
            logoFrame = wp.media({ title: cfg.pick_logo, button: { text: cfg.use_image }, multiple: false, library: { type: 'image' } });
            logoFrame.on('select', function () {
                var a = logoFrame.state().get('selection').first().toJSON();
                $('#lc-logo-url').val(a.url);
                $('#lc-logo-preview').empty().append($('<img>', { src: a.url, alt: '' }));
                $('#lc-remove-logo').prop('hidden', false);
                markUnsaved();
            });
        }
        logoFrame.open();
    });
    $('#lc-remove-logo').on('click', function () {
        $('#lc-logo-url').val('');
        $('#lc-logo-preview').empty().append($('<span>').text(cfg.logo_none));
        $(this).prop('hidden', true);
        markUnsaved();
    });
    $(document).on('click', '.lc-media-btn', function (e) {
        e.preventDefault();
        var target = $(this).data('target');
        var frame = wp.media({ title: cfg.pick_image, button: { text: cfg.use_image }, multiple: false, library: { type: 'image' } });
        frame.on('select', function () {
            $('input[name="' + target + '"]').val(frame.state().get('selection').first().toJSON().url);
            markUnsaved();
        });
        frame.open();
    });

    // ── Collect, save ──
    function collect() {
        var data = {};
        $form.find('input, select, textarea').each(function () {
            var $f = $(this), name = $f.attr('name');
            if (!name) { return; }
            if ($f.attr('type') === 'radio') {
                if ($f.is(':checked')) { data[name] = $f.val(); }
            } else {
                data[name] = $f.val();
            }
        });
        return data;
    }

    function showError(text) {
        $('#lc-error-notice').prop('hidden', false).find('span').text(text || cfg.error_text);
    }

    function setBusy(busy) {
        var $b = $('#lc-save, #lc-save-bottom').prop('disabled', busy);
        $b.find('.lc-btn-text').prop('hidden', busy);
        $b.find('.lc-btn-loading').prop('hidden', !busy);
    }

    function save() {
        setBusy(true);
        $('#lc-error-notice').prop('hidden', true);
        $.post(cfg.ajaxurl, { action: 'loginaura_save', nonce: cfg.nonce, settings: collect() })
            .done(function (res) {
                setBusy(false);
                if (res && res.success) {
                    $('#lc-saved-notice').prop('hidden', false);
                    window.setTimeout(function () { $('#lc-saved-notice').prop('hidden', true); }, 3000);
                    $('#lc-unsaved').prop('hidden', true);
                } else {
                    showError(res && res.data && res.data.message);
                }
            })
            .fail(function (xhr) {
                setBusy(false);
                showError(xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message);
            });
    }
    $('#lc-save, #lc-save-bottom').on('click', save);

    $(document).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); save(); }
    });

    $(window).on('beforeunload', function () {
        if (!$('#lc-unsaved').prop('hidden')) { return ''; }
    });

    // ── Reset ──
    $('#lc-reset').on('click', function () {
        if (!window.confirm(cfg.reset_ask)) { return; }
        $.post(cfg.ajaxurl, { action: 'loginaura_reset', nonce: cfg.nonce })
            .done(function (res) {
                if (res && res.success) {
                    $('#lc-unsaved').prop('hidden', true);
                    window.location.reload();
                } else { showError(res && res.data && res.data.message); }
            })
            .fail(function () { showError(); });
    });
}(jQuery));
