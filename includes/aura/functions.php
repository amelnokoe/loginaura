<?php
/**
 * Small global helpers every Aura plugin can rely on. Guarded, so whichever Aura plugin loads first defines them.
 * They only read the shared `aura_family_plugins` filter, so any copy behaves the same.
 *
 * @package LoginAura
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('aura_family_plugins')) {
    /** All registered Aura plugins, keyed by slug. */
    function aura_family_plugins(): array
    {
        $raw = apply_filters('aura_family_plugins', []);
        $out = [];
        foreach ((is_array($raw) ? $raw : []) as $entry) {
            if (is_array($entry) && isset($entry['slug']) && is_string($entry['slug']) && preg_match('/^[a-z0-9][a-z0-9-]{0,60}$/', $entry['slug'])) {
                $out[$entry['slug']] = $entry;
            }
        }
        return $out;
    }
}

if (!function_exists('aura_family_has')) {
    /** Is this Aura plugin active, and (optionally) does it offer this feature? */
    function aura_family_has(string $slug, string $feature = ''): bool
    {
        $all = aura_family_plugins();
        if (!isset($all[$slug])) {
            return false;
        }
        return $feature === '' || in_array($feature, (array) ($all[$slug]['features'] ?? []), true);
    }
}
