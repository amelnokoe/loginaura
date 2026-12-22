# Licensing (KSN License Manager)

Login Aura (product `login-aura`) is **free** and is distributed through WordPress.org. It has no key, no activation screen, no updater and **never contacts the licence server on its own**. Updates come from WordPress.org, which does not allow a plugin to update itself from elsewhere.

Paid features are separate **add-on plugins**, each with its **own product slug and own licence key**. Pro sales run through Kelvin's server: https://ksnstudio.com (plugin KSN License Manager; docs in `~/Development/ksn-license-manager/docs`).

## Products (proposal, to confirm; nothing is registered on the server yet)

| Product slug | What | Licence |
|---|---|---|
| `login-aura` | The free core (this plugin) | Free: no key |
| `login-aura-sign-in` | Sign-in Pack: social sign-in (Google first) | Paid, own key |
| `login-aura-security` | Security Pack: custom login URL, address blocklist, login log and analytics | Paid, own key |
| `login-aura-design` | Design Pack: extra themes, animated and video backgrounds, white label, import and export | Paid, own key |
| `login-aura-all-access` | The three packs together (the server's bundle) | Paid, own key |

Email-link sign-in and the sign-in limiter are free (they shipped free in 1.2.0).

**Tiers on every paid product:** `single|Single site|1|365`, `five|Five sites|5|365`, `unlimited|Unlimited sites|0|365`. Yearly. Prices are not set here; the draft bands are on the Notion project page. Expiry policy for WordPress add-ons is `keep-working`: an expired add-on keeps working and stops getting updates.

## What is in the plugin

- `includes/vendor/ksn-license-client/` is the KSN client v0.4.0, copied unmodified (see `VENDORED.md`).
- `LoginAura_Licensing` holds the server address (`https://ksnstudio.com`) and the PUBLIC verification key (id `ff51d248`). Never put a licence key or the signing private key in code.
- `LoginAura_Addon_License` is the contract below. The client is loaded **only when an add-on registers**, so a site with only the free plugin makes no licence requests.
- The **Add-ons** tab of the settings screen lists every registered add-on with a key field, "Check now" and "Deactivate on this site", and its status.

## Add-on contract

In the add-on, on the action `loginaura_loaded`:

```php
add_action( 'loginaura_loaded', function () {
    LoginAura_Addon_License::register( 'login-aura-security', [
        'name'    => 'Login Aura Security Pack',
        'product' => 'login-aura-security',
        'version' => MY_ADDON_VERSION,
        'file'    => MY_ADDON_FILE,   // main plugin file: one-click updates from the licence server
    ] );

    if ( LoginAura_Addon_License::can_run( 'login-aura-security' ) ) { /* the add-on may run */ }
    if ( LoginAura_Addon_License::is_feature_enabled( 'login-aura-security', 'ip-blocklist' ) ) { /* a signed feature flag */ }
} );
```

- The Ed25519 signature, product, site and expiry of the signed token are verified. A plain "valid" answer is never trusted.
- Put real value behind **signed feature flags** (set per tier on the server) or server data, not a bare "is licensed" check. No PHP client is unbypassable.
- Dev and staging addresses (`.local`, `.test`, `localhost`, `staging.*`) are recognised by the server and do not count toward site limits.
- Licence keys are shown only as "key saved", stored by the client, and never logged.

## Test against a local licence server (never the live server)

In the test site's `wp-config.php`, before WordPress loads:

```php
define( 'LOGINAURA_LICENSE_SERVER', 'http://license-hub.local' );
define( 'LOGINAURA_LICENSE_PUBLIC_KEYS', [ '<key id>' => '<public key from the hub Settings screen>' ] );
```

Register the product on the hub (Local site `license-hub`), issue a test licence, activate from the Add-ons tab. Switch add-on licensing off with `define( 'LOGINAURA_LICENSING_DISABLED', true );` or the `loginaura_licensing_enabled` filter.

## Before the first paid add-on ships

- Register the products and tiers on the server (needs Kelvin to confirm slugs, tiers and prices).
- Agree who is paid and who supports buyers (the plugin is owned by Kelvin's brother; payments run through the KSN server and Paystack).
- Point the buy button at the server's `POST /checkout` rather than building a checkout here.
- Sign add-on releases the way Eventry Aura's are signed.
