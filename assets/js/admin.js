/* LoginAura Admin JS */
(function ($) {
    'use strict';

    // ── Tabs ──
    $('.lc-tab').on('click', function () {
        var tab = $(this).data('tab');
        // Deactivate all tabs
        $('.lc-tab').removeClass('active');
        $(this).addClass('active');
        // Hide all free panels (both class and inline style - pro JS uses display:none)
        $('.lc-panel').removeClass('active').css('display', '');
        // Hide all pro panels if present
        $('.lc-panel-pro').removeClass('active').css('display', 'none');
        // Show target panel
        $('#lc-tab-' + tab).addClass('active').css('display', 'block');
    });

    // ── Color pickers ──
    $('.lc-color-picker').wpColorPicker({
        change: markUnsaved,
        clear:  markUnsaved,
    });

    // ── Theme card selection ──
    $('.lc-theme-card').on('click', function () {
        $('.lc-theme-card').removeClass('selected');
        $(this).addClass('selected');
        markUnsaved();
    });

    // ── Toggle switches ──
    $(document).on('click', '.lc-toggle-switch', function () {
        var $toggle = $(this);
        var key     = $toggle.data('key');
        var isOn    = $toggle.hasClass('on');

        $toggle.toggleClass('on');
        $toggle.find('input[type="hidden"]').val(isOn ? '0' : '1');

        // Conditional shows
        if (key === 'show_badge') {
            $('#lc-badge-text-wrap').toggle(!isOn);
        }
        if (key === 'hide_login_errors') {
            $('#lc-error-msg-wrap').toggle(!isOn);
        }

        markUnsaved();
    });

    // ── Background type toggle ──
    $('#lc-bg-type').on('change', function () {
        var val = $(this).val();
        $('#lc-bg-color-wrap').toggle(val === 'color');
        $('#lc-bg-gradient-wrap').toggle(val === 'gradient');
        $('#lc-bg-image-wrap').toggle(val === 'image');
        markUnsaved();
    });

    // ── Mark unsaved on any input change ──
    $('#lc-form').on('input change', 'input, textarea, select', markUnsaved);

    function markUnsaved() {
        $('#lc-unsaved').show();
    }

    // ── Logo upload ──
    var mediaUploader;
    $('#lc-upload-logo').on('click', function (e) {
        e.preventDefault();
        if (mediaUploader) {
            mediaUploader.open();
            return;
        }
        mediaUploader = wp.media({
            title:    'Choose Logo',
            button:   { text: 'Use this image' },
            multiple: false,
            library:  { type: 'image' },
        });
        mediaUploader.on('select', function () {
            var attachment = mediaUploader.state().get('selection').first().toJSON();
            $('#lc-logo-url').val(attachment.url);
            $('#lc-logo-preview').html('<img src="' + attachment.url + '" alt="Logo">');
            $('#lc-remove-logo').show();
            markUnsaved();
        });
        mediaUploader.open();
    });

    $('#lc-remove-logo').on('click', function () {
        $('#lc-logo-url').val('');
        $('#lc-logo-preview').html('<span>No logo — click to upload</span>');
        $(this).hide();
        markUnsaved();
    });

    // ── Generic media buttons (bg image etc.) ──
    $(document).on('click', '.lc-media-btn', function (e) {
        e.preventDefault();
        var target = $(this).data('target');
        var picker = wp.media({ title: 'Choose Image', button: { text: 'Use this image' }, multiple: false });
        picker.on('select', function () {
            var attachment = picker.state().get('selection').first().toJSON();
            $('input[name="' + target + '"]').val(attachment.url);
            markUnsaved();
        });
        picker.open();
    });

    // ── Collect form data ──
    function collectSettings() {
        var settings = {};
        var $form    = $('#lc-form');

        // Text, url, number, select, textarea inputs
        $form.find('input[type="text"], input[type="url"], input[type="number"], input[type="email"], select, textarea').each(function () {
            var name = $(this).attr('name');
            if (name) settings[name] = $(this).val();
        });

        // Hidden inputs (toggle values)
        $form.find('input[type="hidden"]').each(function () {
            var name = $(this).attr('name');
            if (name) settings[name] = $(this).val();
        });

        // Radio (theme)
        $form.find('input[type="radio"]:checked').each(function () {
            var name = $(this).attr('name');
            if (name) settings[name] = $(this).val();
        });

        // Color pickers
        $form.find('.lc-color-picker').each(function () {
            var name = $(this).attr('name');
            if (name) settings[name] = $(this).val();
        });

        return settings;
    }

    // ── Save ──
    function doSave() {
        var $btn = $('#lc-save, #lc-save-bottom');
        $btn.find('.lc-btn-text').hide();
        $btn.find('.lc-btn-loading').show();

        $.post(LoginAura.ajaxurl, {
            action:   'loginaura_save',
            nonce:    LoginAura.nonce,
            settings: collectSettings(),
        }, function (res) {
            $btn.find('.lc-btn-loading').hide();
            $btn.find('.lc-btn-text').show();

            if (res.success) {
                $('#lc-saved-notice').fadeIn(200).delay(2800).fadeOut(400);
                $('#lc-unsaved').hide();
            } else {
                alert(LoginAura.error_text);
            }
        }).fail(function () {
            $btn.find('.lc-btn-loading').hide();
            $btn.find('.lc-btn-text').show();
            alert(LoginAura.error_text);
        });
    }

    $('#lc-save, #lc-save-bottom').on('click', doSave);

    // Keyboard shortcut: Ctrl/Cmd + S
    $(document).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            doSave();
        }
    });

    // ── Reset ──
    $('#lc-reset').on('click', function () {
        if (! confirm('Reset all LoginAura settings to defaults? This cannot be undone.')) return;

        $.post(LoginAura.ajaxurl, {
            action: 'loginaura_reset',
            nonce:  LoginAura.nonce,
        }, function (res) {
            if (res.success) {
                location.reload();
            }
        });
    });

}(jQuery));
