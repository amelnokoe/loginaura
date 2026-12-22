<?php
/**
 * Plugs a licensed product into the normal WordPress update screen. Updates appear under Dashboard > Updates and
 * install with one click, only while the licence is active (the server decides). The download link is fetched fresh
 * at install time and the zip is checked against the announced SHA-256 before WordPress unpacks it.
 *
 * @package KSN\License
 */

declare(strict_types=1);

namespace KSN\License;

if (!class_exists(__NAMESPACE__ . '\\Updater')) {
    final class Updater
    {
        public function __construct(private Client $client, private string $plugin_file, private string $product)
        {
            add_filter('pre_set_site_transient_update_plugins', [$this, 'inject']);
            add_filter('plugins_api', [$this, 'details'], 20, 3);
            add_filter('upgrader_pre_download', [$this, 'pre_download'], 10, 3);
            add_action('upgrader_process_complete', [$this, 'clear_cache'], 10, 0);
        }

        private function basename(): string
        {
            return plugin_basename($this->plugin_file);
        }

        private function slug(): string
        {
            return dirname($this->basename());
        }

        public function inject($transient)
        {
            if (!is_object($transient) || empty($transient->checked)) {
                return $transient;
            }
            $info = $this->client->update_info();
            if ($info && !empty($info['update_available']) && !empty($info['compatible'])) {
                $transient->response[$this->basename()] = Update_Info::to_update($info, $this->basename(), $this->slug(), $this->product);
            }

            return $transient;
        }

        public function details($result, $action, $args)
        {
            if ($action !== 'plugin_information' || !is_object($args) || ($args->slug ?? '') !== $this->slug()) {
                return $result;
            }
            $info = $this->client->update_info();

            return $info && !empty($info['update_available']) ? Update_Info::to_details($info + ['product' => $this->product], $this->slug()) : $result;
        }

        /** Swap the placeholder for a fresh signed link, download it and verify the checksum. */
        public function pre_download($reply, $package, $upgrader)
        {
            if (!is_string($package) || !Update_Info::is_placeholder($package, $this->product)) {
                return $reply;
            }
            $info = $this->client->update_info(true);
            if (!$info || empty($info['update_available']) || empty($info['download_url'])) {
                return new \WP_Error('ksnlc_no_update', 'The update is no longer available. Check that your licence is active.');
            }
            $file = download_url((string) $info['download_url'], 300);
            if (is_wp_error($file)) {
                return $file;
            }
            if (!Update_Info::checksum_ok((string) ($info['sha256'] ?? ''), (string) hash_file('sha256', $file))) {
                @unlink($file);

                return new \WP_Error('ksnlc_checksum', 'The downloaded update failed its integrity check, so it was not installed.');
            }

            return $file;
        }

        public function clear_cache(): void
        {
            $this->client->clear_update_cache();
        }
    }
}
