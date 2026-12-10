/* LoginAura — Customizer Preview JS
   Handles live postMessage updates in the Customizer preview */
(function ($) {
    'use strict';
    var api = wp.customize;

    // Reload preview on any LoginAura setting change
    // (full refresh approach — simplest and most reliable for login page)
    api.bind('change', function (setting) {
        if (setting.id.indexOf('loginaura_settings') === 0) {
            api.previewer.refresh();
        }
    });

}(jQuery));

/* ============================================================ */

/* LoginAura — Customizer Controls JS
   Handles conditional show/hide in the Customizer sidebar */
(function ($) {
    'use strict';
    var api = wp.customize;

    api.bind('ready', function () {

        // Show/hide bg controls based on bg_type
        api('loginaura_settings[bg_type]', function (setting) {
            setting.bind(function (val) {
                api.control('loginaura_settings[bg_color]',         function(c){ c.toggle(val === 'color'); });
                api.control('loginaura_settings[bg_image_url]',     function(c){ c.toggle(val === 'image'); });
                api.control('loginaura_settings[bg_gradient_from]', function(c){ c.toggle(val === 'gradient'); });
                api.control('loginaura_settings[bg_gradient_to]',   function(c){ c.toggle(val === 'gradient'); });
                api.control('loginaura_settings[bg_gradient_angle]',function(c){ c.toggle(val === 'gradient'); });
            });
        });

        // Show/hide badge text based on show_badge
        api('loginaura_settings[show_badge]', function (setting) {
            setting.bind(function (val) {
                api.control('loginaura_settings[badge_text]', function(c){ c.toggle(!!val); });
            });
        });

        // Show/hide generic error message based on hide_login_errors
        api('loginaura_settings[hide_login_errors]', function (setting) {
            setting.bind(function (val) {
                api.control('loginaura_settings[generic_error_message]', function(c){ c.toggle(!!val); });
            });
        });

    });

}(jQuery));
