/* Login Aura: Customizer sidebar. Shows the fields that apply and fills in a theme's values. */
(function ($) {
    'use strict';
    var api = wp.customize;
    var cfg = window.LoginAuraPresets || { option: 'loginaura_settings', presets: {} };

    function id(key) { return cfg.option + '[' + key + ']'; }

    function toggleControl(key, show) {
        api.control(id(key), function (control) { control.toggle(!!show); });
    }

    api.bind('ready', function () {

        // Background fields follow the background type.
        api(id('bg_type'), function (setting) {
            function sync(val) {
                toggleControl('bg_color', val === 'color');
                toggleControl('bg_image_url', val === 'image');
                toggleControl('bg_gradient_from', val === 'gradient');
                toggleControl('bg_gradient_to', val === 'gradient');
                toggleControl('bg_gradient_angle', val === 'gradient');
            }
            sync(setting.get());
            setting.bind(sync);
        });

        api(id('show_badge'), function (setting) {
            toggleControl('badge_text', setting.get());
            setting.bind(function (val) { toggleControl('badge_text', val); });
        });

        api(id('hide_login_errors'), function (setting) {
            toggleControl('generic_error_message', setting.get());
            setting.bind(function (val) { toggleControl('generic_error_message', val); });
        });

        // Choosing a theme fills in its colours. "Custom" leaves everything as it is.
        api(id('theme'), function (setting) {
            setting.bind(function (theme) {
                var preset = cfg.presets[theme];
                if (!preset) { return; }
                $.each(preset, function (key, value) {
                    api(id(key), function (s) { s.set(value); });
                });
            });
        });
    });
}(jQuery));
