/* Login Aura: the "email me a login link" button on the login page. */
(function () {
    'use strict';
    var cfg = window.loginauraMagic;
    if (!cfg) { return; }

    document.addEventListener('DOMContentLoaded', function () {
        var trigger = document.getElementById('loginaura-magic-trigger');
        var row     = document.getElementById('loginaura-magic-email-row');
        var input   = document.getElementById('loginaura-magic-email');
        var send    = document.getElementById('loginaura-magic-send');
        var msg     = document.getElementById('loginaura-magic-msg');
        if (!trigger || !row || !input || !send || !msg) { return; }

        // WordPress prints this block before "Remember me"; it reads better under the sign-in button.
        var wrap = trigger.closest('.loginaura-magic-wrap');
        var submit = document.querySelector('#loginform .submit');
        if (wrap && submit && submit.parentNode) { submit.parentNode.insertBefore(wrap, submit.nextSibling); }

        function show(kind, text) {
            msg.className = 'loginaura-magic-msg ' + kind;
            msg.textContent = text;
        }

        trigger.addEventListener('click', function () {
            row.classList.add('visible');
            trigger.style.display = 'none';
            var user = document.getElementById('user_login');
            if (user && user.value.indexOf('@') !== -1) { input.value = user.value; }
            input.focus();
        });

        send.addEventListener('click', function () {
            var email = input.value.trim();
            if (email.indexOf('@') < 1) { show('error', cfg.i18n.invalid); return; }

            send.disabled = true;
            send.textContent = cfg.i18n.sending;
            msg.className = 'loginaura-magic-msg';

            var data = new FormData();
            data.append('action', 'loginaura_magic_send');
            data.append('nonce', cfg.nonce);
            data.append('email', email);
            var redirect = document.querySelector('#loginform input[name="redirect_to"]');
            if (redirect) { data.append('redirect_to', redirect.value); }

            fetch(cfg.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    send.disabled = false;
                    send.textContent = cfg.i18n.send;
                    if (res && res.success) {
                        show('success', res.data.message);
                        input.disabled = true;
                        send.style.display = 'none';
                    } else {
                        show('error', (res && res.data && res.data.message) || cfg.i18n.failed);
                    }
                })
                .catch(function () {
                    send.disabled = false;
                    send.textContent = cfg.i18n.send;
                    show('error', cfg.i18n.failed);
                });
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); send.click(); }
        });
    });
}());
