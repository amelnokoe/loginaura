# Login Aura: release details

Text for the Login Aura page on the website (the settings screen links there from its What's new tab).
Add each release at the top, here, in `readme.txt` and in `includes/class-loginaura-changelog.php`.
Publishing to the live website needs approval.

## 1.3.0 (not released yet)

### A new look
The settings screen and the login page now follow the same design as the other Aura plugins: real icons in
place of emoji, and a calm indigo-and-slate palette. New installs start on the Aura theme. Dark has been
redesigned and Minimal now has readable contrast. The settings screen has light and dark mode, which follows
your device; the sun and moon switch overrides it until the device setting changes.

### Easier setup
A four-step guide opens after activation: pick a look, add your logo and turn on protection, with a live
preview. Settings are grouped into Overview, Design, Sign-in, Security, Add-ons and Tools. Beside Overview and
Design you see your real login page, including changes you have not saved yet. The old Customizer panel has
been removed; your saved settings are not affected.

### Sign-in
- Every role on your site can have its own page to go to after signing in.
- People sent to the login page from a link now return to that link.
- When Booking Aura is active, the login page can link to your booking page (switch under Tools).

### Security fixes (please update)
- A paused address could still sign in by guessing the right password.
- The visitor's address was read from headers anyone can fake. It now uses the connection address, unless you
  choose the header your proxy or CDN sends.
- The email link form revealed which addresses have an account.
- Email links are now stored as a hash, work only on the login page, and a wrong link no longer uses up the
  real one.
- Login page text could be changed by editing the page address.
- An attempt limit of 0 could pause an address for ever.
- The general "wrong details" message now also covers the lost password screen.

### Other fixes
- Turning on the email link no longer causes a fatal error on the login page.
- Themes no longer override the colours you set, and the button wording and tagline now work.
- Saving settings no longer brings back the WordPress logo.

### Your data
**Delete all data on uninstall** (Tools) is off by default, so deleting the plugin keeps your settings. Turn it
on first if you want a clean removal: settings, setup state, attempt counts and pauses, preview drafts and
unused email links are deleted. On a multisite network each site decides for itself. Add-ons store and remove
their own data. The light or dark choice for the settings screen lives in your browser, not on the site.

### Also
- A What's new tab, and an Add-ons tab that turns installed add-ons on and off.
- Translatable text throughout.
- Support for add-ons, which are licensed separately. Login Aura itself stays free and makes no licence checks.
- The "Login page by Login Aura" link is off by default.
- Fonts and screenshots are no longer bundled, so the plugin is much smaller.

## 1.2.0
- Sign in with an email link.
- Limit failed sign-ins.

## 1.1.1
- Fixed an error on activation caused by a missing language file.

## 1.1.0
- Login Aura has its own place in the dashboard menu.

## 1.0.0
- First release: themes, branding, redirects and a live preview.
