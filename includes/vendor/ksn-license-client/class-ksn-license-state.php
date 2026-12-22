<?php
/**
 * Pure licence-state logic for the KSN client: no WordPress calls, so it is unit tested.
 *
 * State array: status (active|grace|expired|suspended|revoked|invalid|inactive|unknown),
 * last_good_at (unix time the server last confirmed the licence usable), checked_at, expires_at, tier,
 * token (signed token from the server, v0.2), access_mode and features (copied from the token for display only).
 *
 * v0.2: when public keys are supplied ($ctx['keys']), the stored token is the ONLY source of truth. Editing the
 * saved status or features in the database changes nothing, because is_usable() re-verifies the Ed25519 signature.
 *
 * @package KSN\License
 */

declare(strict_types=1);

namespace KSN\License;

if (!class_exists(__NAMESPACE__ . '\\State')) {
    final class State
    {
        public const OFFLINE_GRACE = 14 * 86400;

        private const DEFINITIVE = [
            'license_expired'   => 'expired',
            'license_revoked'   => 'revoked',
            'license_suspended' => 'suspended',
            'invalid_license'   => 'invalid',
            'not_activated'     => 'inactive',
        ];

        public static function empty(): array
        {
            return [
                'status' => 'unknown', 'last_good_at' => 0, 'checked_at' => 0, 'expires_at' => null, 'tier' => '',
                'token' => '', 'access_mode' => '', 'features' => [],
            ];
        }

        /**
         * Same rules as the server's Url_Normalizer: "host[:port][/path]" lower case, no scheme, "www." or default ports.
         */
        public static function normalize_site(string $url): string
        {
            $url = trim($url);
            if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
                $url = 'http://' . $url;
            }
            $parts = parse_url($url);
            if ($parts === false || empty($parts['host'])) {
                return '';
            }
            $host = strtolower($parts['host']);
            if (str_starts_with($host, 'www.')) {
                $host = substr($host, 4);
            }
            $port = $parts['port'] ?? null;
            if ($port !== null && !in_array($port, [80, 443], true)) {
                $host .= ':' . $port;
            }
            $path = isset($parts['path']) ? rtrim(strtolower($parts['path']), '/') : '';

            return $host . $path;
        }

        /**
         * Verify a signed token against trusted public keys (kid => base64url key).
         *
         * @param array<string,string> $keys
         * @return array<string,mixed>|null Payload if the signature is valid, else null.
         */
        public static function verify_token(string $token, array $keys): ?array
        {
            if ($token === '' || !function_exists('sodium_crypto_sign_verify_detached')) {
                return null;
            }
            $parts = explode('.', $token);
            if (count($parts) !== 2) {
                return null;
            }
            $payload = json_decode(self::unb64($parts[0]), true);
            if (!is_array($payload) || !isset($payload['kid']) || !is_string($payload['kid']) || !isset($keys[$payload['kid']])) {
                return null;
            }
            $public = self::unb64((string) $keys[$payload['kid']]);
            $sig    = self::unb64($parts[1]);
            if (strlen($public) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES) {
                return null;
            }

            return sodium_crypto_sign_verify_detached($sig, $parts[0], $public) ? $payload : null;
        }

        private static function unb64(string $text): string
        {
            $out = base64_decode(strtr($text, '-_', '+/'), true);

            return $out === false ? '' : $out;
        }

        /**
         * Fold one server answer into the stored state.
         *
         * @param int        $http  HTTP status; 0 when the server could not be reached.
         * @param array|null $body  Decoded JSON body, if any.
         * @param array      $ctx   Optional v0.2 context: keys (kid => public key), product (slug), site (this site's URL).
         *                          With keys set, a success answer without a valid token for this product and site is refused.
         */
        public static function apply_response(array $state, int $http, ?array $body, int $now, array $ctx = []): array
        {
            $state += self::empty();
            $keys   = (array) ($ctx['keys'] ?? []);

            if ($http === 200 && is_array($body) && !empty($body['success']) && isset($body['license']['status'])) {
                $license = $body['license'];

                if ($keys) {
                    $payload = self::verify_token((string) ($body['token'] ?? ''), $keys);
                    $site    = self::normalize_site((string) ($ctx['site'] ?? ''));
                    $ok      = $payload !== null
                        && ($payload['product'] ?? null) === ($ctx['product'] ?? null)
                        && ($payload['site'] ?? null) === $site
                        && (int) ($payload['exp'] ?? 0) >= $now
                        && abs($now - (int) ($payload['iat'] ?? 0)) <= 86400; // a replayed old answer is refused
                    if (!$ok) {
                        $state['status']     = 'invalid';
                        $state['token']      = '';
                        $state['checked_at'] = $now;

                        return $state;
                    }
                    $state['token']       = (string) $body['token'];
                    $state['access_mode'] = (string) ($payload['access_mode'] ?? '');
                    $state['features']    = (array) ($payload['features'] ?? []);
                }

                $state['status']     = (string) $license['status'];
                $state['expires_at'] = $license['expires_at'] ?? null;
                $state['tier']       = (string) ($license['tier'] ?? '');
                $state['checked_at'] = $now;
                if (in_array($state['status'], ['active', 'grace'], true) || ($keys && self::mode_runs($state['access_mode']))) {
                    $state['last_good_at'] = $now;
                }

                return $state;
            }

            $code = is_array($body) ? (string) ($body['code'] ?? '') : '';
            if ($http >= 400 && $http < 500 && isset(self::DEFINITIVE[$code])) {
                $state['status']      = self::DEFINITIVE[$code];
                $state['checked_at']  = $now;
                $state['token']       = '';
                $state['access_mode'] = '';
                $state['features']    = [];

                return $state;
            }

            // Unreachable, 5xx, rate limited or an unexpected answer: never punish the customer for our outage.
            return $state;
        }

        private static function mode_runs(string $mode): bool
        {
            return $mode === 'full' || $mode === 'no_updates';
        }

        /**
         * The verified token payload, or null. Only meaningful when keys are configured.
         *
         * @return array<string,mixed>|null
         */
        public static function verified(array $state, int $now, array $ctx, int $offline_grace = self::OFFLINE_GRACE): ?array
        {
            $state  += self::empty();
            $payload = self::verify_token((string) $state['token'], (array) ($ctx['keys'] ?? []));
            if ($payload === null
                || ($payload['product'] ?? null) !== ($ctx['product'] ?? null)
                || ($payload['site'] ?? null) !== self::normalize_site((string) ($ctx['site'] ?? ''))
                || ($now - (int) ($payload['iat'] ?? 0)) > $offline_grace
            ) {
                return null;
            }

            return $payload;
        }

        /**
         * Should the product's paid features run right now?
         *
         * Without $ctx keys this is the v0.1 behaviour (trusts the stored status). With keys it trusts only the
         * signed token: full or no_updates (expired "keep working" add-ons) run; read_only and blocked do not.
         */
        public static function is_usable(array $state, int $now, int $offline_grace = self::OFFLINE_GRACE, array $ctx = []): bool
        {
            $state += self::empty();
            if (!empty($ctx['keys'])) {
                $payload = self::verified($state, $now, $ctx, $offline_grace);

                return $payload !== null && self::mode_runs((string) ($payload['access_mode'] ?? ''));
            }
            if (!in_array($state['status'], ['active', 'grace'], true)) {
                return false;
            }

            return ($now - (int) $state['last_good_at']) <= $offline_grace;
        }

        /** Access mode from the verified token: full, no_updates, read_only, blocked, or '' when unverified. */
        public static function access_mode(array $state, int $now, array $ctx, int $offline_grace = self::OFFLINE_GRACE): string
        {
            $payload = self::verified($state, $now, $ctx, $offline_grace);

            return $payload === null ? '' : (string) ($payload['access_mode'] ?? '');
        }

        /** Is a paid feature enabled? Needs a verified token, a running access mode and the feature in the signed list. */
        public static function feature_enabled(array $state, string $feature, int $now, array $ctx, int $offline_grace = self::OFFLINE_GRACE): bool
        {
            $payload = self::verified($state, $now, $ctx, $offline_grace);
            if ($payload === null || !self::mode_runs((string) ($payload['access_mode'] ?? ''))) {
                return false;
            }

            return in_array(strtolower($feature), array_map('strtolower', (array) ($payload['features'] ?? [])), true);
        }

        /** Human label for the settings screen. */
        public static function label(array $state, int $now, int $offline_grace = self::OFFLINE_GRACE, array $ctx = []): string
        {
            $state += self::empty();
            if (in_array($state['status'], ['active', 'grace'], true) && !self::is_usable($state, $now, $offline_grace, $ctx)) {
                return !empty($ctx['keys']) && self::verified($state, $now, $ctx, $offline_grace) === null && $state['token'] !== ''
                    ? 'Licence could not be verified. Check it again.'
                    : 'Could not reach the licence server for too long';
            }

            return match ($state['status']) {
                'active'    => 'Active',
                'grace'     => 'Expired (grace period)',
                'expired'   => 'Expired',
                'suspended' => 'Suspended',
                'revoked'   => 'Revoked',
                'invalid'   => 'Invalid key or response',
                'inactive'  => 'Not activated on this site',
                default     => 'Not activated',
            };
        }
    }
}
