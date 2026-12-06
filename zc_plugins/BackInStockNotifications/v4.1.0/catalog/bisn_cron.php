<?php

declare(strict_types=1);

/**
 * Back In Stock Notifications cron endpoint.
 *
 * URL:  /bisn_cron.php?key=YOUR_KEY
 * CLI:  php bisn_cron.php key=YOUR_KEY
 *
 * Copied to the catalog root on plugin install (encapsulated plugins are not web-routable).
 *
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @author ZenExpert (https://zenexpert.com)
 * @copyright  Copyright 2026 ZenExpert
 */

if (PHP_SAPI === 'cli') {
    foreach ($argv as $arg) {
        if (str_starts_with((string)$arg, 'key=')) {
            $_GET['key'] = substr((string)$arg, 4);
        }
    }
    $_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/bisn_cron.php';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
}

require __DIR__ . '/includes/application_top.php';

header('Content-Type: text/plain; charset=utf-8');

$key = isset($_GET['key']) ? (string)$_GET['key'] : '';
$expected = defined('BISN_CRON_KEY') ? (string)BISN_CRON_KEY : '';

if ($expected === '' || $key === '' || !hash_equals($expected, $key)) {
    http_response_code(403);
    echo "Forbidden\n";
    require DIR_WS_INCLUDES . 'application_bottom.php';
    exit;
}

if (!class_exists('BisnCronService', false)) {
    foreach (glob(DIR_FS_CATALOG . 'zc_plugins/BackInStockNotifications/*/catalog/includes/classes/BisnCronService.php') ?: [] as $classFile) {
        require_once $classFile;
        break;
    }
}

if (!class_exists('BisnCronService', false)) {
    http_response_code(500);
    echo "BISN cron service is not installed.\n";
    require DIR_WS_INCLUDES . 'application_bottom.php';
    exit;
}

try {
    $result = BisnCronService::run();
    echo $result['message'] . "\n";
    if (!empty($result['skipped'])) {
        echo 'skip_reason=' . $result['skipped'] . "\n";
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'BISN cron failed: ' . $e->getMessage() . "\n";
}

require DIR_WS_INCLUDES . 'application_bottom.php';
