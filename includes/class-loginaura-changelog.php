<?php
/**
 * Short release notes shown under Tools > Changelog.
 * Add an entry here, in readme.txt and in docs/changelog.md at every release.
 *
 * @package LoginAura
 */
defined( 'ABSPATH' ) || exit;

final class LoginAura_Changelog {

    /** The plugin's page on the website, which carries the full details. */
    const URL = 'https://afficashpay.com/loginaura';

    /** @return array<string, string[]> Newest first. */
    public static function releases(): array {
        return [
            '1.3.0' => [
                __( 'The Aura look on the settings screen and login page, with light and dark mode.', 'loginaura' ),
                __( 'A setup guide, and settings with a live preview of your real login page.', 'loginaura' ),
                __( 'Important fixes to the email link and the sign-in attempt limit.', 'loginaura' ),
                __( 'Add-on support, a booking link when Booking Aura is active, and this changelog.', 'loginaura' ),
                __( '"Delete all data on uninstall" now removes everything the plugin stored.', 'loginaura' ),
            ],
            '1.2.0' => [ __( 'Sign in with an email link, and a limit on failed sign-ins.', 'loginaura' ) ],
            '1.1.1' => [ __( 'Fixed an error on activation.', 'loginaura' ) ],
            '1.1.0' => [ __( 'Login Aura got its own place in the dashboard menu.', 'loginaura' ) ],
            '1.0.0' => [ __( 'First release: themes, branding, redirects and a live preview.', 'loginaura' ) ],
        ];
    }
}
