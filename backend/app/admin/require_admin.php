<?php
/**
 * Gate for every admin endpoint.
 *
 * Include it FIRST, from the global scope of the endpoint script:
 *
 *     require __DIR__ . '/../admin/require_admin.php';   // from a handler in app/admin/handlers/
 *     // From here on: $conn is the PDO connection, $ADMIN is the signed-in admin row.
 *
 * Only an ACTIVE (non-archived) account whose role is "admin" gets past this file.
 * Everyone else receives a JSON 401/403 and the script stops.
 *
 * How the caller is identified (same model as the intern/officer dashboards):
 *   - the PHP session cookie, plus
 *   - the per-tab id the login page keeps in sessionStorage, sent as the
 *     X-Tab-Id header (a "tabId" POST/GET field also works).
 * The role and archived flag are re-read from the database on EVERY request, so
 * archiving an admin cuts them off immediately.
 *
 * The auth module lives in ../auth/ (bootstrap + auth.php); the DB layer lives in ../core/.
 */
require_once __DIR__ . '/../auth/bootstrap.php';   // config, helpers, secure session
require_once __DIR__ . '/../core/db.php';          // defines $conn (PDO, throws on errors)
require_once __DIR__ . '/../auth/auth.php';        // getUserFromTab()

/** Stop with a JSON error. 401 = not signed in, 403 = signed in but not an admin. */
function admin_deny(int $code, string $message): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'status'  => 'error',
        'code'    => $code === 401 ? 'not_logged_in' : 'forbidden',
        'error'   => $message,
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function admin_tab_id(): string
{
    $id = $_SERVER['HTTP_X_TAB_ID'] ?? ($_POST['tabId'] ?? ($_GET['tabId'] ?? ''));
    return valid_tab_id($id) ? $id : '';
}

/**
 * Sign-in through pages/login keeps the user in $_SESSION['user_id'] instead of a per-tab account.
 * That session is only honoured for requests made by the admin app itself: it sends the custom
 * "X-Requested-With: rias-admin" header, which a cross-site page cannot add without a CORS preflight
 * this server never grants. The role is always re-read from the database, never taken from the session.
 */
function admin_user_from_legacy_session(PDO $conn): ?array
{
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'rias-admin') {
        return null;
    }
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        return null;
    }
    $stmt = $conn->prepare(
        'SELECT user_id, user_email, user_role
           FROM users
          WHERE user_id = ? AND user_is_archived = 0
          LIMIT 1'
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** @return array the admin's users row (user_id, user_email, user_role) */
function require_admin(PDO $conn): array
{
    $tabId = admin_tab_id();

    // getUserFromTab() returns null for "no such tab" AND for archived accounts.
    $user = $tabId !== '' ? getUserFromTab($conn, $tabId) : null;

    // Not signed in per-tab: accept the pages/login session (admin app requests only).
    if (!$user) {
        $user = admin_user_from_legacy_session($conn);
    }

    // We only read the session. Release its lock so parallel admin requests don't queue up.
    session_write_close();

    if (!$user) {
        admin_deny(401, 'Your session has ended. Please sign in again.');
    }
    if (normalize_role((string) $user['user_role']) !== 'admin') {
        admin_deny(403, 'Admin access only.');
    }
    return $user;
}

/**
 * Audit trail in the existing userlogs table.
 * user_id = the admin who acted; userlog_type = what they did; details go in userlog_device_info as JSON.
 * Never throws: a logging problem must not undo or block the action itself.
 */
function admin_log(PDO $conn, int $adminId, string $type, array $detail = []): void
{
    try {
        $conn->prepare(
            'INSERT INTO userlogs (user_id, userlog_type, userlog_ip_address, userlog_device_info)
             VALUES (?, ?, ?, ?)'
        )->execute([
            $adminId,
            substr($type, 0, 255),
            client_ip(),
            $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE) : null,
        ]);
    } catch (\Throwable $ex) {
        error_log('[RIAS admin_log] ' . $ex->getMessage());
    }
}

$ADMIN = require_admin($conn);