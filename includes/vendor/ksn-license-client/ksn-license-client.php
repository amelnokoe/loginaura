<?php
/**
 * Loader for the KSN licence client. Require this one file from your product.
 *
 * @package KSN\License
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/class-ksn-license-state.php';
require_once __DIR__ . '/class-ksn-license-update-info.php';
require_once __DIR__ . '/class-ksn-license-client.php';
require_once __DIR__ . '/class-ksn-license-updater.php';
