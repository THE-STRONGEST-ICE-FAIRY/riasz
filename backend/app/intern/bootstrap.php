<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/session.php';
require_once __DIR__ . '/../core/db.php';

start_secure_session();

if (!function_exists('getDbConnection')) {
    function getDbConnection(): PDO {
        global $pdo, $conn;
        if (isset($pdo) && $pdo instanceof PDO) {
            return $pdo;
        }
        if (isset($conn) && $conn instanceof PDO) {
            return $conn;
        }
        throw new RuntimeException('Database connection ($pdo) is not initialized.');
    }
}

if (!function_exists('jsonResponse')) {
    function jsonResponse(array $payload, int $status = 200): void {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        http_response_code($status);
        echo json_encode($payload);
        exit;
    }
}

if (!function_exists('resolveTabId')) {
    /**
     * Strictly resolves the tab ID sent by the current browser tab.
     * NEVER falls back to $_SESSION['active_tab'] so other tabs cannot hijack this tab.
     */
    function resolveTabId(array $input = []): string {
        $candidates = [
            $_SERVER['HTTP_X_TAB_ID'] ?? '',
            $_GET['tabId'] ?? '',
            $_GET['tab'] ?? '',
            $_POST['tabId'] ?? '',
            $_POST['tab'] ?? '',
            $input['tabId'] ?? '',
            $input['tab'] ?? '',
        ];

        foreach ($candidates as $candidate) {
            $id = trim((string) $candidate);
            if ($id !== '' && valid_tab_id($id)) {
                return $id;
            }
        }

        return '';
    }
}

if (!function_exists('getUserFromTab')) {
    function getUserFromTab(PDO $pdo, string $tabId): ?array {
        if ($tabId === '' || !valid_tab_id($tabId)) {
            return null;
        }

        $entry = null;
        if (isset($_SESSION['accounts'][$tabId])) {
            $entry = $_SESSION['accounts'][$tabId];
        } elseif (isset($_SESSION['tabs'][$tabId])) {
            $entry = $_SESSION['tabs'][$tabId];
        }

        if ($entry === null) {
            return null;
        }

        $userId = is_array($entry) ? (int) ($entry['user_id'] ?? 0) : (int) $entry;
        if ($userId <= 0) {
            return null;
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :uid LIMIT 1");
        $stmt->execute([':uid' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }
}

if (!function_exists('isInternRole')) {
    function isInternRole(array $user): bool {
        $role = strtolower(trim((string) ($user['user_role'] ?? '')));
        return in_array($role, ['intern', 'student'], true);
    }
}

if (!function_exists('requireInternUser')) {
    function requireInternUser(PDO $pdo, string $tabId): array {
        if ($tabId === '') {
            jsonResponse([
                'status'  => 'error',
                'error'   => 'Missing or invalid tab session. Please log in again.',
                'message' => 'Missing or invalid tab session. Please log in again.',
            ], 401);
        }

        $user = getUserFromTab($pdo, $tabId);
        if (!$user) {
            jsonResponse([
                'status'  => 'error',
                'error'   => 'Not logged in for this tab.',
                'message' => 'Not logged in for this tab.',
            ], 401);
        }

        if (!isInternRole($user)) {
            jsonResponse([
                'status'  => 'error',
                'error'   => 'Access denied for this role.',
                'message' => 'This tab is not signed in as an intern.',
            ], 403);
        }

        return $user;
    }
}

if (!function_exists('tableHasColumn')) {
    function tableHasColumn(PDO $pdo, string $table, string $column): bool {
        static $cache = [];
        $key = $table . '.' . $column;
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE :col");
        $stmt->execute([':col' => $column]);
        return $cache[$key] = (bool) $stmt->fetch();
    }
}

if (!function_exists('fetchFullInternProfile')) {
    function fetchFullInternProfile(PDO $pdo, int $userId, string $tabId = ''): ?array {
        $yearLevelSelect = tableHasColumn($pdo, 'interns', 'intern_year_level')
            ? 'i.intern_year_level'
            : 'NULL AS intern_year_level';

        $stmt = $pdo->prepare("
            SELECT
                u.*,
                su.schooluser_id,
                su.schooluser_given_id,
                su.schooluser_password,
                su.profile_photo,
                i.intern_id,
                i.intern_birthdate,
                i.intern_gender,
                i.intern_city,
                i.intern_province_or_state,
                i.intern_postal_code,
                i.intern_country,
                {$yearLevelSelect}
            FROM users u
            LEFT JOIN schoolusers su ON su.user_id = u.user_id
            LEFT JOIN interns i ON i.schooluser_id = su.schooluser_id
            WHERE u.user_id = :uid
            LIMIT 1
        ");
        $stmt->execute([':uid' => $userId]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$profile) {
            return null;
        }

        $profile['has_password'] = trim((string) ($profile['schooluser_password'] ?? '')) !== '';
        $profile['login_method'] = ($tabId !== '' && isset($_SESSION['login_method'][$tabId]))
            ? (string) $_SESSION['login_method'][$tabId]
            : null;

        unset($profile['user_password'], $profile['schooluser_password']);
        return $profile;
    }
}

if (!function_exists('logUserAction')) {
    function logUserAction(PDO $pdo, int $userId, string $action): void {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO userlogs (user_id, action, log_date)
                VALUES (:uid, :action, NOW())
            ");
            $stmt->execute([':uid' => $userId, ':action' => $action]);
        } catch (Throwable $e) {
            error_log('logUserAction skipped: ' . $e->getMessage());
        }
    }
}
