<?php
declare(strict_types=1);

/**
 * Proxy endpoint for the intern module.
 * JS calls: /backend/public/intern/handler.php?target=<name>&action=<action>
 */

$target = $_GET['target'] ?? '';

$map = [
    'get-user-tab' => __DIR__ . '/../../app/intern/get-user-tab.php',
    'getusertab'   => __DIR__ . '/../../app/intern/get-user-tab.php',
    'intern-api'   => __DIR__ . '/../../app/intern/intern-api.php',
    'intern_api'   => __DIR__ . '/../../app/intern/intern-api.php',
];

if (!isset($map[$target]) || !is_file($map[$target])) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(404);
    echo json_encode([
        'status'  => 'error',
        'error'   => 'Unknown handler target.',
        'message' => 'Unknown handler target.',
    ]);
    exit;
}

define('RIAS_VIA_HANDLER', true);
require $map[$target];
