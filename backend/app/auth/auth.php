<?php
/**
 * Helpers for dashboard pages. Include this file (NOT handler.php) to check who is signed in:
 *
 *   require __DIR__ . '/../../backend/app/auth/bootstrap.php';
 *   require __DIR__ . '/../../backend/app/core/db.php';
 *   require __DIR__ . '/../../backend/app/auth/auth.php';
 *   $user = getUserFromTab($conn, $tabId);   // null when not signed in
 *
 * (Adjust the relative depth to match wherever the dashboard page lives.)
 */

function currentUser($tabId)
{
    return $_SESSION['accounts'][$tabId] ?? null;
}

function getUserFromTab(PDO $conn, $tabId)
{
    if (!is_string($tabId) || !isset($_SESSION['accounts'][$tabId]['user_id'])) {
        return null;
    }

    $stmt = $conn->prepare(
        'SELECT user_id, user_email, user_role
           FROM users
          WHERE user_id = ? AND user_is_archived = 0
          LIMIT 1'
    );
    $stmt->execute([$_SESSION['accounts'][$tabId]['user_id']]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Fallback redirect target when a role has no configured landing page.
 * Built from BASE_URL + LOGIN_PATH so it works whether the docroot is
 * public/, backend/, or a subdirectory.
 */
function fallback_login_url(): string
{
    return rtrim(BASE_URL, '/') . LOGIN_PATH . '/login.php';
}

/** Backwards-compatible name used by the old handler. */
function roleswitch($role)
{
    return role_redirect((string) $role) ?? fallback_login_url();
}