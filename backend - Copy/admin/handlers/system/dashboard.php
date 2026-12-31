<?php
require __DIR__ . '/../../require_admin.php';
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');

function sys_json($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function sys_fail(string $message, int $code = 400): void {
    sys_json(['status' => 'error', 'message' => $message], $code);
}

try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    if ($action !== 'dashboard') sys_fail('Unknown action.', 404);

    $scalar = fn($sql) => (int)$conn->query($sql)->fetchColumn();
    $users             = $scalar('SELECT COUNT(*) FROM users WHERE user_is_archived=0');
    $interns           = $scalar('SELECT COUNT(*) FROM interns');
    $activeInternships = $scalar('SELECT COUNT(*) FROM internships WHERE internship_date_ended IS NULL OR internship_date_ended >= CURDATE()');
    $schools           = $scalar('SELECT COUNT(*) FROM schools');
    $programs          = $scalar('SELECT COUNT(*) FROM programs');
    $archived          = $scalar('SELECT COUNT(*) FROM users WHERE user_is_archived=1');

    $roles  = $conn->query("SELECT COALESCE(NULLIF(user_role,''),'Unassigned') role, COUNT(*) total FROM users WHERE user_is_archived=0 GROUP BY user_role ORDER BY total DESC")->fetchAll(PDO::FETCH_ASSOC);
    $recent = $conn->query('SELECT user_id,user_first_name,user_last_name,user_email,user_role,user_date_created FROM users ORDER BY user_date_created DESC LIMIT 8')->fetchAll(PDO::FETCH_ASSOC);
    $logs   = $conn->query("SELECT l.userlog_id,l.userlog_type,l.userlog_timestamp,l.userlog_ip_address,u.user_first_name,u.user_last_name FROM userlogs l LEFT JOIN users u ON u.user_id=l.user_id ORDER BY l.userlog_timestamp DESC,l.userlog_id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);

    sys_json([
        'status' => 'success',
        'stats'  => compact('users', 'interns', 'activeInternships', 'schools', 'programs', 'archived'),
        'roles'         => $roles,
        'recent_users'  => $recent,
        'recent_logs'   => $logs,
    ]);
} catch (Throwable $e) {
    error_log('[RIAS dashboard] ' . $e->getMessage());
    sys_fail('Dashboard request failed: ' . $e->getMessage(), 500);
}