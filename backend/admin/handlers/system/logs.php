<?php
require __DIR__ . '/../../require_admin.php';
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');

function sys_json($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    if ($action !== 'logs') { http_response_code(404); sys_json(['status' => 'error', 'message' => 'Unknown action.']); }

    $q    = trim($_GET['q']    ?? '');
    $type = trim($_GET['type'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 25;
    $where = [];
    $args  = [];

    if ($q !== '') {
        $where[] = "(l.userlog_type LIKE ? OR l.userlog_ip_address LIKE ? OR l.userlog_device_info LIKE ? OR u.user_first_name LIKE ? OR u.user_last_name LIKE ? OR u.user_email LIKE ?)";
        for ($i = 0; $i < 6; $i++) $args[] = '%' . $q . '%';
    }
    if ($type !== '') { $where[] = 'l.userlog_type LIKE ?'; $args[] = '%' . $type . '%'; }

    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $conn->prepare("SELECT COUNT(*) FROM userlogs l LEFT JOIN users u ON u.user_id=l.user_id$w");
    $countStmt->execute($args);
    $total = (int)$countStmt->fetchColumn();

    $stmt = $conn->prepare(
        "SELECT l.userlog_id, l.user_id, l.userlog_type, l.userlog_timestamp, l.userlog_ip_address,
                l.userlog_device_info, u.user_first_name, u.user_last_name, u.user_email
         FROM userlogs l LEFT JOIN users u ON u.user_id=l.user_id
         $w
         ORDER BY l.userlog_timestamp DESC, l.userlog_id DESC
         LIMIT $limit OFFSET " . (($page - 1) * $limit)
    );
    $stmt->execute($args);

    sys_json([
        'status' => 'success',
        'rows'   => $stmt->fetchAll(PDO::FETCH_ASSOC),
        'total'  => $total,
        'page'   => $page,
        'pages'  => max(1, (int)ceil($total / $limit)),
    ]);
} catch (Throwable $e) {
    error_log('[RIAS logs] ' . $e->getMessage());
    sys_json(['status' => 'error', 'message' => 'Logs request failed: ' . $e->getMessage()], 500);
}