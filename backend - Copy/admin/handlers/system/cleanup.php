<?php
require __DIR__ . '/../../require_admin.php';
header('Cache-Control: no-store');

$adminId = (int)$ADMIN['user_id'];
$action  = $_POST['action'] ?? $_GET['action'] ?? '';

function sys_json($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function sys_fail(string $message, int $code = 400): void {
    sys_json(['status' => 'error', 'message' => $message], $code);
}

try {

    if ($action === 'cleanup_preview' || $action === 'cleanup_run') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') sys_fail('POST required', 405);

        $counts = [
            'passwordresets'  => (int)$conn->query('SELECT COUNT(*) FROM passwordresets WHERE passreset_is_used=1 OR (passreset_date_expiry IS NOT NULL AND passreset_date_expiry < NOW())')->fetchColumn(),
            'onetimepasswords'=> (int)$conn->query('SELECT COUNT(*) FROM onetimepasswords WHERE otp_date_expiry IS NOT NULL AND otp_date_expiry < NOW()')->fetchColumn(),
            'ratelimits'      => (int)$conn->query('SELECT COUNT(*) FROM ratelimits WHERE rl_created < DATE_SUB(NOW(), INTERVAL 30 DAY)')->fetchColumn(),
        ];

        if ($action === 'cleanup_preview') {
            sys_json(['status' => 'success', 'counts' => $counts, 'total' => array_sum($counts)]);
        }

        $conn->beginTransaction();
        $conn->exec('DELETE FROM passwordresets WHERE passreset_is_used=1 OR (passreset_date_expiry IS NOT NULL AND passreset_date_expiry < NOW())');
        $conn->exec('DELETE FROM onetimepasswords WHERE otp_date_expiry IS NOT NULL AND otp_date_expiry < NOW()');
        $conn->exec('DELETE FROM ratelimits WHERE rl_created < DATE_SUB(NOW(), INTERVAL 30 DAY)');
        $conn->commit();

        admin_log($conn, $adminId, 'admin:housekeeping_cleanup', $counts);
        sys_json(['status' => 'success', 'deleted' => $counts, 'total' => array_sum($counts)]);
    }

    if ($action === 'revoke_resets' || $action === 'clear_ratelimits') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') sys_fail('POST required', 405);

        $n = $action === 'revoke_resets'
            ? $conn->exec('DELETE FROM passwordresets WHERE passreset_is_used=0')
            : $conn->exec('DELETE FROM ratelimits');

        admin_log($conn, $adminId, 'admin:' . $action, ['deleted' => $n]);
        sys_json(['status' => 'success', 'deleted' => $n]);
    }

    sys_fail('Unknown action.', 404);
} catch (Throwable $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    error_log('[RIAS cleanup] ' . $e->getMessage());
    sys_fail('Cleanup request failed [' . $action . ']: ' . $e->getMessage(), 500);
}