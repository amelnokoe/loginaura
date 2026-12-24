=== Login Aura ===
Contributors: amel65, dehblakklehbol
Tags: custom login, login page, login logo, magic link, login security
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Give your WordPress login page your own look. Add your logo, colours and background, send people to the right page, and keep guessers out.

== Description ==

**Your site has a look. Your login page should have it too.** Login Aura replaces the plain WordPress login screen with one that carries your logo, your colours and your background. Pick a theme, change what you like, and watch your real login page update beside the settings before you save. There is no code to write.

It is for agencies handing a site to a client, schools and churches with members who sign in, communities, and anyone who wants the first screen to feel like the rest of the site.

= Start with a theme =

* **Aura**: a white card on a soft grey page with an indigo button
* **Dark**: a dark slate page and card with a light accent
* **Minimal**: the form and nothing else
* **Custom**: every colour is yours to choose

Choosing a theme fills in its colours. Change any of them afterwards.

= Make it yours =

* Upload your logo, set its size and choose where it links
* Write your own page title and a line under the logo
* Use a plain colour, a gradient or a photo as the background
* Set the colours of the card, the button, the fields and the links
* Change the width of the form and the roundness of its corners
* Add a grid, a glow or a line across the card, or leave them off
* Add your own footer text and your own CSS

= Show only what people need =

* Show or hide "Lost your password?", "Remember me", the register link and the link back to your site
* Use one general message for wrong details, so the page does not say whether a username exists

= Send people to the right place =

* Choose where people land after they log in, for everyone or for each role (including roles your plugins add)
* If someone was sent to the login page from a link, they go back to that link
* Choose where people go when they log out

= Sign in with an email link =

Turn on a button that sends a one-time link by email. The link works once and expires after 10 minutes. The page gives the same answer whether or not the address has an account, and requests are limited so the form cannot be used to flood an inbox.

= Limit failed sign-ins =

After too many wrong attempts from one address, sign-in from that address is paused for a while. You choose the number of attempts and how long the pause lasts, and you can have an email when it happens. If your site is behind a proxy or CDN, say which header carries the visitor's address.

= Light on your site =

Login Aura loads its styles on the login page and on its own settings screen, so the rest of your site stays as fast as it was. It does not contact any other server.

== Installation ==

1. In your WordPress dashboard, go to **Plugins > Add New Plugin** and search for "Login Aura".
2. Click **Install Now**, then **Activate**.
3. Open **Login Aura** in the dashboard menu.
4. Pick a theme, add your logo and choose your colours.
5. Save, then open your login page in a private window to see it as your visitors will.

== Frequently Asked Questions ==

= Do I need to know any code? =

No. Everything has a setting. There is a box for your own CSS if you want it.

= Does it change my login address? =

No. Your login page stays where it is. Login Aura changes how it looks and where people go afterwards.

= Can different users go to different pages after they log in? =

Yes. Set one page for everyone, and a different page for any role on your site. A page someone was heading to when they were asked to log in always wins.

= Is the email link safe to turn on? =

Each link works once and expires after 10 minutes. Only a hash of it is kept in your database. Because a link signs in without a password, a two-step sign-in plugin will not ask for its code. If you need that, leave this feature off, or limit it with the `loginaura_magic_link_allowed` filter.

= I am locked out after too many tries. How do I get back in? =

Wait for the pause to end, run `wp loginaura unlock --all` (or `wp loginaura unlock` followed by the address), or add `define( 'LOGINAURA_DISABLE_LIMITER', true );` to wp-config.php to switch the limit off.

= Does it work with WooCommerce? =

It works alongside WooCommerce and styles the main WordPress login page. The login form on the WooCommerce My Account page keeps your theme's look.

= My site is behind Cloudflare or another proxy. Will the limit work? =

Yes. Under Security, choose the header your proxy sets. Leave it on the default if you are not sure. Anyone can send these headers themselves, so only choose one your host really sets.

= Will it slow down my site? =

No. Its styles load on the login page and its settings screen, not on the pages your visitors read.

= What if I do not like what I made? =

Use the reset button to go back to the defaults, or deactivate the plugin to bring back the standard WordPress login page.

= Will I lose my settings if I deactivate it? =

No. Your settings are kept and come back when you activate it again. They are only removed if you turn on the option to delete them when the plugin is deleted.

= I am upgrading. Will my login page change? =

No. Your saved look stays exactly as it was. The new Aura theme is the starting point for new installs, and you can pick it any time.

== Screenshots ==

1. The Aura theme: a white card on a soft grey page.
2. The Dark theme.
3. The Minimal theme.
4. The settings screen, where you choose a theme and set up the form.
5. The live preview beside the settings: your real login page, with changes you have not saved yet.
6. Sign in with an email link, under the login button.
7. The standard WordPress login page, before Login Aura.

== Changelog ==

= 1.3.0 =
* New: the Aura look. Settings screen and login page now follow the same design as Eventry Aura and Booking Aura, with real icons in place of emoji and a calm indigo-and-slate palette.
* New: an Aura theme (the default for new installs), a redesigned Dark theme, and a Minimal theme with readable contrast.
* New: a setup guide that opens after you activate the plugin: pick a look, add your logo, turn on protection, with a live preview.
* New: the settings screen is organised into Overview, Design, Sign-in, Security, Add-ons and Tools, with a live preview of your real login page (including changes you have not saved) beside Overview and Design.
* New: light and dark mode on the settings screen and setup guide. It follows your device; the sun and moon switch overrides it until your device setting changes.
* Changed: the WordPress Customizer panel is gone. The same settings, with a more exact preview, are in the settings screen. Saved settings are not affected.
* New: redirects for every role on your site, not only four.
* New: choose which header carries the visitor's address, for sites behind a proxy or CDN.
* New: one general error message now also covers the lost password screen.
* Fixed: sign-in by email link caused a fatal error on the login page when it was turned on.
* Fixed: a paused address could still sign in by guessing the right password.
* Fixed: the visitor's address was taken from headers anyone can fake, which let guessers dodge the limit or lock out someone else. It now uses the connection address unless you choose a header.
* Fixed: an attempt limit of 0 could pause an address for ever. All limits now stay within safe values.
* Fixed: the email link form revealed which addresses have an account. Everyone gets the same answer, and requests are limited.
* Fixed: email links are stored as a hash, work only on the login page, and a wrong link no longer uses up the real one.
* Fixed: login page text could be changed by editing the address of the page. Messages now come from a fixed list.
* Fixed: edits in the Live Customizer did not reach the login page.
* Fixed: a theme overrode the colours you set. What you save is now what the page shows.
* Fixed: the button wording and the line under the logo did nothing.
* Fixed: people sent to the login page from a link were taken to the dashboard instead of back to the link.
* Fixed: saving the settings brought back the WordPress logo.
* Changed: the "Login page by Login Aura" link is off by default.
* Changed: the plugin no longer bundles fonts or screenshots, so it is much smaller.
* Added: translatable text throughout, and groundwork for paid add-ons that are licensed separately. Login Aura itself stays free and makes no licence checks.
* Added: a booking link on the login page when Booking Aura is active, with its own switch.
* Added: a What's new tab, and an Add-ons tab that turns installed add-ons on and off.
* Fixed: tabs sit in the middle of their bar, and faint text and borders are easier to see in light and dark mode.
* Changed: "Delete all data on uninstall" (off by default) now also removes attempt counts, pauses and other temporary data, on every site of a network.

= 1.2.0 =
* New: sign in with an email link.
* New: limit failed sign-ins.

= 1.1.1 =
* Fixed: an error on activation caused by a missing language file.

= 1.1.0 =
* New: Login Aura has its own place in the dashboard menu.

= 1.0.0 =
* First release, with themes, branding, redirects and a live preview.

== Upgrade Notice ==

= 1.3.0 =
Fixes a fatal error on the login page when the email link is on, closes a way past the sign-in limit, and gives the plugin the Aura look. Your saved login page does not change.
