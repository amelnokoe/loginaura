# Login Aura

A WordPress plugin that gives the login page your own look, sends people to the right page after they sign in, and adds sign-in by email link and a limit on failed attempts. Free on [WordPress.org](https://wordpress.org/plugins/loginaura/).

Part of the Aura family. It follows the same design as Eventry Aura and Booking Aura, and talks to its siblings through the shared Aura registry and events (see [docs/integration.md](docs/integration.md)).

## Requirements

WordPress 5.9 or newer, PHP 7.4 or newer.

## Develop

```bash
php tests/run.php        # logic tests, no WordPress needed
for f in $(git ls-files '*.php'); do php -l "$f"; done
```

The settings are one option, `loginaura_settings`. `LoginAura_Settings::defaults()` lists every key; `LoginAura_Admin::sanitize()` is the single place a saved value is cleaned. The login page is drawn from CSS variables (`--la-*`) set in `LoginAura_Login::build_dynamic_css()`; `assets/css/login.css` holds the rest.

Releases that change saved settings bump `LoginAura_Settings::DB_VERSION` and add a step to `migrate_settings()`, so existing sites keep their look.

## Build a release zip

`.distignore` lists what stays out (store assets in `assets/wporg`, docs, tests). Put `assets/wporg/*` in the WordPress.org SVN `/assets` folder.

## Paid add-ons

Login Aura is free and never contacts a licence server. Paid add-ons are separate plugins licensed through KSN License Manager: see [docs/licensing.md](docs/licensing.md).

## Licence

GPL v2 or later.
