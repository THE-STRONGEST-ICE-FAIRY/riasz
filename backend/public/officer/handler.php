<?php
declare(strict_types=1);

/**
 * Officer handler proxy.
 * Routes /backend/public/officer/handler.php?target=<name>&...
 * to non-web-accessible PHP handlers under backend/app/officer/.
 */

require_once __DIR__ . '/../../app/officer/require_officer.php';

$target = trim((string) ($_GET['target'] ?? ''));

$map = [
    'users'                   => __DIR__ . '/../../app/officer/users.php',
    'interns'                 => __DIR__ . '/../../app/officer/api/interns.php',
    'companies'               => __DIR__ . '/../../app/officer/api/companies.php',
    'departments-supervisors' => __DIR__ . '/../../app/officer/api/departments-supervisors.php',
    'lookups'                 => __DIR__ . '/../../app/officer/api/lookups.php',
    'progress'                => __DIR__ . '/../../app/officer/api/progress.php',
    'rubrics'                 => __DIR__ . '/../../app/officer/api/rubrics.php',
    'reports'                 => __DIR__ . '/../../app/officer/api/reports.php',
];

if ($target === '' || !isset($map[$target])) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Unknown handler target.',
    ]);
    exit;
}

$file = $map[$target];
if (!is_file($file)) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Handler file not found.',
    ]);
    exit;
}

require $file;
