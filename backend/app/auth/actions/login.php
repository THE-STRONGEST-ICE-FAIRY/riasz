<?php
/**
 * login (email + password)
 */
function action_login(PDO $db, array $in, string $tabId): void
{
    $email    = require_valid_email($in);
    $password = $in['password'] ?? null;

    if (!is_string($password) || $password === '' || strlen($password) > 1024) {
        json_out(['status' => 'error', 'field' => 'password', 'message' => 'Please enter your password.'], 422);
    }

    $kMail = rl_key('login:e', $email);
    $kIp   = rl_key('login:i', client_ip());

    $wait = max(
        rl_retry_after($db, $kMail, LOGIN_MAX_FAIL_MAIL, LOGIN_WINDOW),
        rl_retry_after($db, $kIp, LOGIN_MAX_FAIL_IP, LOGIN_WINDOW)
    );
    if ($wait > 0) {
        throttled_out($wait, 'sign-in attempts');
    }

    $user = find_active_user($db, $email);

    // Always run one password_verify so "no such account" costs the same as "wrong password".
    $dummy = '$2y$10$abcdefghijklmnopqrstuuwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0';
    $ok = password_verify($password, $user ? (string) $user['schooluser_password'] : $dummy);

    if (!$user || !$ok) {
        rl_hit($db, $kMail);
        rl_hit($db, $kIp);
        json_out(['status' => 'error', 'field' => 'password', 'message' => BAD_CREDENTIALS], 401);
    }

    $redirect = role_redirect((string) $user['user_role']);
    if ($redirect === null) {
        error_log('[RIAS] unknown role "' . $user['user_role'] . '" for user ' . $user['user_id']);
        json_out(['status' => 'error', 'message' => 'Your account role is not set up yet. Please contact support.'], 403);
    }

    if (password_needs_rehash((string) $user['schooluser_password'], PASSWORD_DEFAULT)) {
        $db->prepare('UPDATE schoolusers SET schooluser_password = ? WHERE schooluser_id = ?')
           ->execute([password_hash($password, PASSWORD_DEFAULT), $user['schooluser_id']]);
    }

    rl_clear($db, $kMail);
    establish_session($tabId, (int) $user['user_id']);
    $_SESSION['login_method'][$tabId] = 'password';

    json_out([
        'status'   => 'success',
        'message'  => 'Signed in.',
        'role'     => normalize_role((string) $user['user_role']),
        'redirect' => $redirect,
    ]);
}
