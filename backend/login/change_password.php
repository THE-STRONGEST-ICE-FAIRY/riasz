<?php
declare(strict_types=1);

/**
 * changepassword.php — set or change the CURRENT logged-in user's password.
 *
 * Two flows, decided server-side by whether a password already exists:
 *   1. First-time set  — user logged in (e.g. via OTP) but has no password yet.
 *                        No current-password field required.
 *   2. Change existing — user has a password. Current password must match.
 *
 * Auth resolution order (works across intern / admin / officer):
 *   1. tabId from request (matches admin & intern)
 *   2. Common $_SESSION keys used by other endpoints (officer)
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

function cwp_fail(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['status' => 'error', 'success' => false, 'message' => $msg, 'error' => $msg]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    cwp_fail('Method not allowed.', 405);
}

function cwp_current_user(PDO $pdo, array $data) {
    // 1) tabId (admin + intern)
    $tabId = '';
    try {
        if (function_exists('resolveTabId')) $tabId = (string) resolveTabId($data);
    } catch (\Throwable $ignored) {}
    if ($tabId !== '' && function_exists('getUserFromTab')) {
        try {
            $u = getUserFromTab($pdo, $tabId);
            if ($u) return $u;
        } catch (\Throwable $ignored) {}
    }

    // 2) Session fallbacks (officer, or any cookie-only login)
    foreach (['user_id', 'active_user_id', 'officer_id', 'admin_id', 'auth_user_id'] as $k) {
        if (!empty($_SESSION[$k])) {
            $st = $pdo->prepare('SELECT * FROM users WHERE user_id = ? AND user_is_archived = 0 LIMIT 1');
            $st->execute([(int) $_SESSION[$k]]);
            $u = $st->fetch();
            if ($u) return $u;
        }
    }
    if (!empty($_SESSION['user']['user_id'])) {
        $st = $pdo->prepare('SELECT * FROM users WHERE user_id = ? AND user_is_archived = 0 LIMIT 1');
        $st->execute([(int) $_SESSION['user']['user_id']]);
        $u = $st->fetch();
        if ($u) return $u;
    }
    return null;
}

try {
    $pdo = getDbConnection();

    $raw  = file_get_contents('php://input');
    $body = json_decode($raw ?: '', true);
    if (!is_array($body)) $body = [];
    $data = array_merge($_GET, $_POST, $body);

    $user = cwp_current_user($pdo, $data);
    if (!$user) cwp_fail('Not authenticated.', 401);

    $userId = (int) $user['user_id'];

    $st = $pdo->prepare('SELECT schooluser_id, schooluser_password FROM schoolusers WHERE user_id = ? LIMIT 1');
    $st->execute([$userId]);
    $su = $st->fetch();
    if (!$su) cwp_fail('This account is not linked to a school user record.', 400);

    $hasPassword = !empty($su['schooluser_password']);

    $currentPw = (string) ($data['current_password'] ?? '');
    $newPw     = (string) ($data['new_password'] ?? '');
    $confirmPw = (string) ($data['confirm_password'] ?? '');

    if ($newPw === '')      cwp_fail('Please enter a new password.');
    if ($newPw !== $confirmPw) cwp_fail('New passwords do not match.');

    if ($hasPassword) {
        if ($currentPw === '') cwp_fail('Please enter your current password.');
        if (!password_verify($currentPw, (string) $su['schooluser_password'])) {
            cwp_fail('Current password is incorrect.', 401);
        }
    }

    // Use the same policy reset.php enforces, when the helper is available.
    if (function_exists('password_problems')) {
        $probs = password_problems($newPw, (string) ($user['user_email'] ?? ''));
        if (!empty($probs)) cwp_fail((string) $probs[0], 400);
    } elseif (strlen($newPw) < 8) {
        cwp_fail('Password must be at least 8 characters.');
    }

    $hash = password_hash($newPw, PASSWORD_DEFAULT);

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE schoolusers SET schooluser_password = ? WHERE schooluser_id = ?')
            ->execute([$hash, (int) $su['schooluser_id']]);

        // The new password invalidates any outstanding reset links / OTPs.
        try { $pdo->prepare('DELETE FROM passwordresets WHERE schooluser_id = ?')->execute([(int) $su['schooluser_id']]); } catch (\Throwable $ignored) {}
        try { $pdo->prepare('DELETE FROM onetimepasswords WHERE schooluser_id = ?')->execute([(int) $su['schooluser_id']]); } catch (\Throwable $ignored) {}

        $pdo->commit();
    } catch (\Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    if (function_exists('logUserAction')) {
        try { logUserAction($pdo, $userId, $hasPassword ? 'Changed own password' : 'Set initial password'); } catch (\Throwable $ignored) {}
    }

    echo json_encode([
        'status'  => 'success',
        'success' => true,
        'message' => $hasPassword ? 'Password changed successfully.' : 'Password set successfully.',
    ]);
} catch (\Throwable $e) {
    error_log('changepassword.php error: ' . $e->getMessage());
    cwp_fail('Something went wrong. Please try again.', 500);
}