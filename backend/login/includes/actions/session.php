<?php
/**
 * whoami + logout
 */
function action_whoami(PDO $db, string $tabId): void
{
    $user = getUserFromTab($db, $tabId);
    $redirect = $user ? role_redirect((string) $user['user_role']) : null;

    if ($user && $redirect !== null) {
        json_out(['status' => 'success', 'authenticated' => true, 'redirect' => $redirect]);
    }
    json_out(['status' => 'success', 'authenticated' => false]);
}

function action_logout(string $tabId): void
{
    unset($_SESSION['accounts'][$tabId], $_SESSION['otp_pending'][$tabId]);

    if (($_SESSION['active_tab'] ?? null) === $tabId) {
        unset($_SESSION['active_tab']);
    }

    // Last signed-in tab gone -> drop the whole session and cookie.
    if (empty($_SESSION['accounts'])) {
        destroy_session_completely();
    }

    json_out(['status' => 'success', 'message' => 'Signed out.']);
}