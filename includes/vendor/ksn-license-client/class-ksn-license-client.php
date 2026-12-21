<?php
/**
 * KSN licence client for WordPress plugins. Copy this folder into a product and require this file.
 *
 *   require_once __DIR__ . '/vendor-ksn/ksn-license-client/ksn-license-client.php';
 *   $license = new \KSN\License\Client([
 *       'server'  => 'https://ksnstudio.com',
 *       'product' => 'vibe-entry-payments-pack',
 *       'version' => MY_PLUGIN_VERSION,
 *       // Public key(s) shown on the server's Settings screen. REQUIRED for tamper-proof checks.
 *       'public_keys' => ['<key id>' => '<public key>'],
 *       // Optional: one-click updates from the licence server. __FILE__ of the plugin's main file.
 *       'plugin_file' => __FILE__,
 *       'channel'     => 'stable',   // or 'beta'
 *       'free'        => true,       // optional: a FREE product needs no licence key, it only receives updates
 *   ]);
 *   $license->register_settings_page('vibe-entry');   // optional activation screen under a parent menu
 *   if ($license->is_valid()) { ... paid features ... }
 *   if ($license->is_feature_enabled('reports')) { ... a feature in the signed token ... }
 *   $license->access_mode();   // full | no_updates | read_only | blocked ('' if unverified)
 *
 * @package KSN\License
 */

declare(strict_types=1);

namespace KSN\License;

if (!class_exists(__NAMESPACE__ . '\\Client')) {
    final class Client
    {
        public const CLIENT_VERSION = '0.4.0';

        private string $server;
        private string $product;
        private string $version;
        private string $option;
        private string $hook;
        /** @var array<string,string> kid => public key */
        private array $keys;
        private string $channel;
        private bool $free;

        /**
         * @param array{server:string,product:string,version?:string,public_keys?:array<string,string>} $config
         */
        public function __construct(array $config)
        {
            $this->server  = untrailingslashit($config['server']);
            $this->product = sanitize_key($config['product']);
            $this->version = (string) ($config['version'] ?? '');
            $this->option  = 'ksnlc_' . $this->product;
            $this->hook    = 'ksnlc_check_' . $this->product;
            $this->keys    = array_filter((array) ($config['public_keys'] ?? []), 'is_string');
            $this->channel = ($config['channel'] ?? 'stable') === 'beta' ? 'beta' : 'stable';
            $this->free    = !empty($config['free']);

            add_action($this->hook, [$this, 'check']);
            add_action('init', [$this, 'schedule']);
            if (!empty($config['plugin_file'])) {
                new Updater($this, (string) $config['plugin_file'], $this->product);
            }
        }

        public function schedule(): void
        {
            if (!wp_next_scheduled($this->hook)) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'twicedaily', $this->hook);
            }
        }

        // ---------------------------------------------------------------- public API

        public function is_valid(): bool
        {
            return State::is_usable($this->state(), time(), State::OFFLINE_GRACE, $this->ctx());
        }

        /** Is a feature listed in the signed token? False when the token is missing, tampered or for another site. */
        public function is_feature_enabled(string $feature): bool
        {
            return State::feature_enabled($this->state(), $feature, time(), $this->ctx());
        }

        /** full | no_updates | read_only | blocked, or '' when there is no verified token (or no public key configured). */
        public function access_mode(): string
        {
            return State::access_mode($this->state(), time(), $this->ctx());
        }

        /** @return array State plus 'label' and 'has_key'. */
        public function status(): array
        {
            $state = $this->state();

            return $state + ['label' => State::label($state, time(), State::OFFLINE_GRACE, $this->ctx()), 'has_key' => $this->key() !== '', 'verified' => $this->keys !== []];
        }

        /** @return true|\WP_Error */
        public function activate(string $key)
        {
            $key = strtoupper(trim($key));
            $res = $this->request('activate', $key);
            if (is_wp_error($res)) {
                return $res;
            }
            if ($res['http'] === 200 && !empty($res['body']['success'])) {
                $state = State::apply_response($this->state(), 200, $res['body'], time(), $this->ctx());
                if ($this->keys && $state['status'] === 'invalid') {
                    // The server answered "valid" without a signature we trust: do not accept it.
                    $this->save($state);

                    return new \WP_Error('untrusted_response', 'The licence server response could not be verified. Check the server address and public key.');
                }
                update_option($this->option . '_key', $key, false);
                $this->save($state);

                return true;
            }

            return new \WP_Error((string) ($res['body']['code'] ?? 'activation_failed'), (string) ($res['body']['message'] ?? 'Activation failed.'));
        }

        /** @return true|\WP_Error */
        public function deactivate()
        {
            $res = $this->request('deactivate', $this->key());
            if (is_wp_error($res)) {
                return $res;
            }
            delete_option($this->option . '_key');
            delete_option($this->option);

            return true;
        }

        /** Re-validate against the server (runs twice a day from cron). */
        public function check(): void
        {
            if ($this->key() === '') {
                return;
            }
            $res = $this->request('validate', $this->key());
            $http = is_wp_error($res) ? 0 : $res['http'];
            $body = is_wp_error($res) ? null : $res['body'];
            $this->save(State::apply_response($this->state(), $http, $body, time(), $this->ctx()));
        }

        // ---------------------------------------------------------------- updates

        /**
         * What the update server offers this site (cached 12 hours; $force skips the cache, used right before a download).
         * Returns null when there is no key, the licence is not entitled to updates, or the server cannot be reached.
         *
         * @return array<string,mixed>|null
         */
        public function update_info(bool $force = false): ?array
        {
            if ($this->key() === '' && !$this->free) {
                return null;
            }
            $cache = 'ksnlc_upd_' . $this->product;
            if (!$force) {
                $hit = get_transient($cache);
                if (is_array($hit)) {
                    return $hit['info'];
                }
            }
            global $wp_version;
            $res = $this->request('updates/check', $this->key(), ['channel' => $this->channel], false);
            if (is_wp_error($res) || $res['http'] !== 200 || empty($res['body']['success'])) {
                // Not entitled (expired, revoked, not activated) or server trouble: offer nothing, and try again later.
                set_transient($cache, ['info' => null], HOUR_IN_SECONDS);

                return null;
            }
            $info = $res['body'];
            unset($info['success'], $info['code'], $info['message']);
            set_transient($cache, ['info' => $info], 12 * HOUR_IN_SECONDS);

            return $info;
        }

        public function clear_update_cache(): void
        {
            delete_transient('ksnlc_upd_' . $this->product);
        }

        // ---------------------------------------------------------------- admin screen

        public function register_settings_page(string $parent_slug, string $title = 'Licence'): void
        {
            $slug = 'ksnlc-' . $this->product;
            add_action('admin_menu', function () use ($parent_slug, $title, $slug): void {
                add_submenu_page($parent_slug, $title, $title, 'manage_options', $slug, [$this, 'render_settings_page']);
            });
            add_action('admin_post_ksnlc_' . $this->product, [$this, 'handle_form']);
        }

        public function handle_form(): void
        {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('You do not have permission to do that.'), 403);
            }
            check_admin_referer('ksnlc_' . $this->product);
            $op     = isset($_POST['op']) ? sanitize_key(wp_unslash((string) $_POST['op'])) : '';
            $result = true;
            if ($op === 'activate') {
                $result = $this->activate(isset($_POST['license_key']) ? sanitize_text_field(wp_unslash((string) $_POST['license_key'])) : '');
            } elseif ($op === 'deactivate') {
                $result = $this->deactivate();
            } elseif ($op === 'check') {
                $this->check();
            }
            $args = is_wp_error($result) ? ['ksnlc_error' => rawurlencode($result->get_error_message())] : ['ksnlc_done' => 1];
            wp_safe_redirect(add_query_arg($args, wp_get_referer() ?: admin_url()));
            exit;
        }

        public function render_settings_page(): void
        {
            $status = $this->status();
            echo '<div class="wrap"><h1>' . esc_html(get_admin_page_title()) . '</h1>';
            if (isset($_GET['ksnlc_error'])) { // phpcs:ignore WordPress.Security.NonceVerification
                echo '<div class="notice notice-error"><p>' . esc_html(sanitize_text_field(rawurldecode(wp_unslash((string) $_GET['ksnlc_error'])))) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
            } elseif (isset($_GET['ksnlc_done'])) { // phpcs:ignore WordPress.Security.NonceVerification
                echo '<div class="notice notice-success"><p>Done.</p></div>';
            }
            echo '<p>Status: <strong>' . esc_html($status['label']) . '</strong>';
            if (!empty($status['expires_at'])) {
                echo ' &middot; renews/expires ' . esc_html(wp_date(get_option('date_format'), strtotime((string) $status['expires_at']))); // phpcs:ignore
            }
            echo '</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            wp_nonce_field('ksnlc_' . $this->product);
            echo '<input type="hidden" name="action" value="ksnlc_' . esc_attr($this->product) . '">';
            if ($status['has_key']) {
                echo '<p>Licence key: <code>••••' . esc_html(substr($this->key(), -4)) . '</code></p>';
                echo '<button class="button" name="op" value="check">Check now</button> ';
                echo '<button class="button" name="op" value="deactivate">Deactivate on this site</button>';
            } else {
                echo '<p><input type="text" name="license_key" class="regular-text" placeholder="KSN-XXXXX-XXXXX-XXXXX-XXXXX" autocomplete="off"></p>';
                echo '<button class="button button-primary" name="op" value="activate">Activate</button>';
            }
            echo '</form></div>';
        }

        // ---------------------------------------------------------------- internals

        /** Context for State: trusted public keys, this product and this site. */
        private function ctx(): array
        {
            return ['keys' => $this->keys, 'product' => $this->product, 'site' => home_url()];
        }

        private function key(): string
        {
            return (string) get_option($this->option . '_key', '');
        }

        private function state(): array
        {
            $state = get_option($this->option, []);

            return is_array($state) ? $state + State::empty() : State::empty();
        }

        private function save(array $state): void
        {
            update_option($this->option, $state, false);
        }

        /** @return array{http:int, body:array|null}|\WP_Error WP_Error only when the server cannot be reached. */
        private function request(string $action, string $key, array $extra = [], bool $licenses_prefix = true)
        {
            global $wp_version;
            $response = wp_remote_post($this->server . '/wp-json/ksn-lm/v1/' . ($licenses_prefix ? 'licenses/' : '') . $action, [
                'timeout' => 10,
                'body'    => $extra + [
                    'product'     => $this->product,
                    'license_key' => $key,
                    'site_url'    => home_url(),
                    'version'     => $this->version,
                    'wp_version'  => $wp_version,
                    'php_version' => PHP_VERSION,
                ],
                'headers' => ['Accept' => 'application/json', 'User-Agent' => 'KSN-License-Client/' . self::CLIENT_VERSION],
            ]);
            if (is_wp_error($response)) {
                return new \WP_Error('server_unreachable', 'Could not reach the licence server. Please try again later.');
            }
            $body = json_decode((string) wp_remote_retrieve_body($response), true);

            return ['http' => (int) wp_remote_retrieve_response_code($response), 'body' => is_array($body) ? $body : null];
        }
    }
}
