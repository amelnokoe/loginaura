<?php
/**
 * Turns the update server's answer into the objects WordPress expects (pure: no WordPress calls, so it is unit tested).
 *
 * @package KSN\License
 */

declare(strict_types=1);

namespace KSN\License;

if (!class_exists(__NAMESPACE__ . '\\Update_Info')) {
    final class Update_Info
    {
        /** Placeholder package URL. The real, short-lived link is fetched at install time (it expires after an hour). */
        public static function placeholder(string $product): string
        {
            return 'ksnlc://' . $product;
        }

        public static function is_placeholder(string $package, string $product): bool
        {
            return $package === self::placeholder($product);
        }

        /**
         * Entry for $transient->response[$basename].
         *
         * @param array<string,mixed> $r Server answer (update_available, version, requires_php, requires_wp, tested_wp, ...).
         */
        public static function to_update(array $r, string $basename, string $slug, string $product): object
        {
            return (object) [
                'id'           => 'ksn/' . $slug,
                'slug'         => $slug,
                'plugin'       => $basename,
                'new_version'  => (string) ($r['version'] ?? ''),
                'url'          => '',
                'package'      => self::placeholder($product),
                'tested'       => (string) ($r['tested_wp'] ?? ''),
                'requires'     => (string) ($r['requires_wp'] ?? ''),
                'requires_php' => (string) ($r['requires_php'] ?? ''),
            ];
        }

        /** Entry for the "View details" popup. The changelog is shown as plain text inside a block, never as HTML. */
        public static function to_details(array $r, string $slug): object
        {
            $log = trim((string) ($r['changelog'] ?? ''));

            return (object) [
                'name'          => (string) ($r['name'] ?? $slug),
                'slug'          => $slug,
                'version'       => (string) ($r['version'] ?? ''),
                'tested'        => (string) ($r['tested_wp'] ?? ''),
                'requires'      => (string) ($r['requires_wp'] ?? ''),
                'requires_php'  => (string) ($r['requires_php'] ?? ''),
                'sections'      => ['changelog' => '<pre style="white-space:pre-wrap">' . htmlspecialchars($log !== '' ? $log : 'No notes for this release.', ENT_QUOTES, 'UTF-8') . '</pre>'],
                'download_link' => self::placeholder((string) ($r['product'] ?? $slug)),
            ];
        }

        /** Does the downloaded file match the checksum the server announced? */
        public static function checksum_ok(string $expected_sha256, string $actual_sha256): bool
        {
            return $expected_sha256 !== '' && hash_equals(strtolower($expected_sha256), strtolower($actual_sha256));
        }
    }
}
