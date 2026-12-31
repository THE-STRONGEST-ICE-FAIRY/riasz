<?php
declare(strict_types=1);

/**
 * Officer auth gatekeeper.
 * Required by backend/public/officer/handler.php before dispatching any officer handler.
 */

require_once __DIR__ . '/../auth/bootstrap.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../auth/auth.php';

function ro_fail(string $message, int $code = 401): void {
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode([
        'success' => false,
        'status'  => 'error',
        'message' => $message,
        'error'   => $message,
    ]);
    exit;
}

function ro_request_data(): array {
    $data = array_merge($_GET, $_POST);
    $raw  = file_get_contents('php://input');
    if ($raw !== false && $raw !== '') {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $data = array_merge($data, $json);
        }
    }
    return $data;
}

function ro_resolve_tab_id(array $data): string {
    $header = $_SERVER['HTTP_X_TAB_ID'] ?? '';
    if ($header !== '') {
        return trim((string) $header);
    }
    if (!empty($data['tabId'])) {
        return trim((string) $data['tabId']);
    }
    if (function_exists('resolveTabId')) {
        try {
            return trim((string) resolveTabId($data));
        } catch (\Throwable $ignored) {}
    }
    return '';
}

$roData  = ro_request_data();
$roTabId = ro_resolve_tab_id($roData);
$roUser  = null;

// 1) Per-tab auth
if ($roTabId !== '' && function_exists('getUserFromTab')) {
    try {
        $roUser = getUserFromTab($conn, $roTabId);
    } catch (\Throwable $ignored) {}
}

// 2) Legacy session auth (requires X-Requested-With: rias-officer)
if (!$roUser) {
    $xrw = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    if (strcasecmp($xrw, 'rias-officer') === 0) {
        foreach (['user_id', 'active_user_id', 'officer_id', 'auth_user_id'] as $k) {
            if (!empty($_SESSION[$k])) {
                $st = $conn->prepare('SELECT * FROM users WHERE user_id = ? AND user_is_archived = 0 LIMIT 1');
                $st->execute([(int) $_SESSION[$k]]);
                $roUser = $st->fetch(PDO::FETCH_ASSOC) ?: null;
                if ($roUser) break;
            }
        }
        if (!$roUser && !empty($_SESSION['user']['user_id'])) {
            $st = $conn->prepare('SELECT * FROM users WHERE user_id = ? AND user_is_archived = 0 LIMIT 1');
            $st->execute([(int) $_SESSION['user']['user_id']]);
            $roUser = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    }
}

if (!$roUser) {
    ro_fail('Not authenticated.', 401);
}

$roRole = strtolower(trim((string) ($roUser['user_role'] ?? '')));
if (!in_array($roRole, ['officer', 'internship_officer', 'io'], true)) {
    ro_fail('Forbidden: officer role required.', 403);
}

// Expose authenticated officer user for downstream handlers
$currentOfficer = $roUser;
