<?php
/**
 * Admin handler proxy.
 *
 * Keeps app/admin/handlers/* non-web-accessible while letting the admin SPA
 * reach them via /backend/public/admin/handler.php?target=<name>.
 *
 * Pure passthrough — the target handler authenticates itself via require_admin.php.
 * Query string and request body are forwarded untouched; only `target` is consumed.
 *
 * Each target lists one or more candidate filenames. The first existing file on
 * disk wins — this tolerates the reference-tree's user-table.php / user_table.php
 * ambiguity without needing a rename.
 */
$target = $_GET['target'] ?? $_POST['target'] ?? '';

$map = [
    'masterlist' => ['masterlist.php'],
    'users'      => ['users.php'],
    'user-table' => ['user-table.php', 'user_table.php'],
    'user_table' => ['user-table.php', 'user_table.php'],
    'bulk'       => ['bulk.php'],
    'dashboard'  => ['system/dashboard.php'],
    'cleanup'    => ['system/cleanup.php'],
    'database'   => ['system/database.php'],
    'logs'       => ['system/logs.php'],
];

if (!isset($map[$target])) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status'  => 'error',
        'message' => 'Unknown handler target: ' . htmlspecialchars((string)$target, ENT_QUOTES, 'UTF-8'),
    ]);
    exit;
}

$base = __DIR__ . '/../../app/admin/handlers/';
foreach ($map[$target] as $file) {
    $path = $base . $file;
    if (is_file($path)) {
        require $path;
        exit;
    }
}

http_response_code(500);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'status'  => 'error',
    'message' => 'Handler file not found for target: ' . $target,
]);