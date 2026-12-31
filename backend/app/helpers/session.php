<?php
/**
 * Session start, CSRF token handling, and per-tab account tracking.
 * Targets PHP 7.4+.
 */

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(?string $sent): bool
{
    return is_string($sent)
        && $sent !== ''
        && !empty($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $sent);
}

/** Each browser tab gets a random id from the client; it is only ever used as an array key. */
function valid_tab_id($id): bool
{
    return is_string($id) && preg_match('/^[a-f0-9-]{16,64}$/i', $id) === 1;
}

/** Create the signed-in state for one tab. Keeps the accounts[tab][user_id] shape dashboards expect. */
function establish_session(string $tabId, int $userId): void
{
    session_regenerate_id(true);

    if (!isset($_SESSION['accounts']) || !is_array($_SESSION['accounts'])) {
        $_SESSION['accounts'] = [];
    }

    unset($_SESSION['accounts'][$tabId]);
    $_SESSION['accounts'][$tabId] = ['user_id' => $userId, 'login_at' => time()];

    while (count($_SESSION['accounts']) > MAX_TAB_ACCOUNTS) {
        reset($_SESSION['accounts']);
        unset($_SESSION['accounts'][key($_SESSION['accounts'])]);
    }

    $_SESSION['active_tab'] = $tabId;
    unset($_SESSION['otp_pending'][$tabId]);
}

function destroy_session_completely(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}