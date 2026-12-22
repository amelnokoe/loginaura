# Aura family integration (Login Aura API 1)

Login Aura follows the Aura contract described in Booking Aura's `docs/integration.md`: one domain per plugin, public API only, no hard dependency, shared where it makes sense.

**Domain:** the login page, where people go after signing in, and how they prove who they are on that page (email link, attempt limit). Customers, bookings, tickets and stock belong to the other Aura plugins.

## Registry

Login Aura adds itself to the `aura_family_plugins` filter:

```php
[ 'slug' => 'login-aura', 'name' => 'Login Aura', 'version' => '1.3.0', 'api' => '1',
  'features' => [ 'login-page', 'redirects', 'magic-link', 'rate-limit' ] ]
```

Ask from anywhere: `aura_family_has( 'login-aura', 'magic-link' )`.

## Events

```php
add_action( 'aura/login.succeeded', function ( array $login, array $context ) {}, 10, 2 );
// $login   = [ 'user_id' => 12, 'roles' => [ 'editor' ] ]   ids and roles only: no name, email or password
// $context = [ 'at' => 'Y-m-d H:i:s',                       GMT
//              'method' => 'password' | 'email-link' | 'google',
//              'email_verified' => bool ]                   true when this sign-in proved the person reads the account's email
```

It fires for every successful sign-in. Failed sign-ins are not announced; an add-on that needs them uses WordPress's `wp_login_failed`.

## Public API (feature `addon-hooks`)

- `loginaura_sign_in( WP_User $user, string $method, array $args ): string|WP_Error` signs in someone already proven to be who they are, with the same checks, events and redirects as the email link. `$args`: `email_verified`, `remember`, `redirect`.
- `LoginAura_Addon_Panels::redirect( $panel, $message, $is_error )` returns to an add-on panel after its form.

## Filters

- `loginaura_sign_in_allowed( true|WP_Error, WP_User $user, string $method )` refuse a passwordless sign-in.
- `loginaura_magic_link_allowed( bool $allowed, WP_User $user )` stop email-link sign-in for some users or roles.
- `loginaura_admin_panels( array $panels )` settings panels from add-ons: `key => [ group, label, render ]`.
- `loginaura_admin_name( string $name )`, `loginaura_show_maker_credit( bool )` white label for the settings screen.
- `loginaura_themes( array $themes )` extra themes: `slug => [ label, desc, preset ]`.
- `loginaura_licensing_enabled`, `loginaura_license_config` see [licensing.md](licensing.md).

## Action for add-ons

`loginaura_loaded` fires once Login Aura is ready. Paid add-ons register their licence there.

## Bridges

One file per sibling in `includes/integrations/`, loaded only when the sibling is registered and its switch (Tools panel, on by default) is on.

- **Booking Aura:** a link to the booking page under the login form (`BookingAura\Aura\Api::booking_page_url()`). Sending a signed-in customer to their bookings is Booking Aura's own bridge.

## Not done yet

- **Shared Aura admin menu.** Login Aura still has its own top-level menu. Move it under the shared Aura menu when that menu exists in the other plugins.
- **People record.** Login Aura does not write to the shared customer record; it has no customers of its own.
- **Eventry Aura bridge.** It has no public address for a person's tickets yet.
