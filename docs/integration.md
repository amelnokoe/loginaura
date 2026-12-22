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
// $context = [ 'at' => 'Y-m-d H:i:s' ]                      GMT
```

It fires for every successful sign-in (password, email link, any plugin that fires `wp_login`). Failed sign-ins are not announced; an add-on that needs them can use WordPress's own `wp_login_failed`.

## Filters

- `loginaura_magic_link_allowed( bool $allowed, WP_User $user )` stop email-link sign-in for some users or roles.
- `loginaura_licensing_enabled`, `loginaura_license_config` see [licensing.md](licensing.md).

## Action for add-ons

`loginaura_loaded` fires once Login Aura is ready. Paid add-ons register their licence there.

## Not done yet

- **Shared Aura admin menu.** Login Aura still has its own top-level menu. Move it under the shared Aura menu when that menu exists in the other plugins.
- **People record.** Login Aura does not write to the shared customer record; it has no customers of its own.
- **Bridges** (`includes/integrations/<sibling>.php`): none yet. Likely first: Eventry Aura and Booking Aura guest pages using the same Aura look.
