<?php
declare(strict_types=1);

/**
 * bootstrap.php
 * Shared bootstrap: session, timezone, DB connection, and all generic helpers
 * used by getusertab.php and intern_api.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../../utilities/database/database.php';

function getDbConnection(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof PDO) {
        $pdo = $GLOBALS['conn'];
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    $host = '127.0.0.1';
    $db   = 'riasz';
    $user = 'root';
    $pass = '';
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}

function tableHasColumn(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE :col");
        $stmt->execute([':col' => $column]);
        $cache[$key] = (bool) $stmt->fetch();
    } catch (Throwable $e) {
        $cache[$key] = false;
    }

    return $cache[$key];
}

function logUserAction(PDO $pdo, int $userId, string $actionText): void {
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO userlogs (user_id, userlog_action, userlog_timestamp) VALUES (:uid, :act, NOW())"
        );
        $stmt->execute([':uid' => $userId, ':act' => $actionText]);
    } catch (Throwable $e) {
        error_log('logUserAction failed: ' . $e->getMessage());
    }
}

function resolveTabId(array $input = []): string {
    return trim((string) (
        $_POST['tabId']
        ?? $_GET['tabId']
        ?? $input['tabId']
        ?? $_POST['tab']
        ?? $_GET['tab']
        ?? $input['tab']
        ?? $_SESSION['active_tab']
        ?? 'default'
    ));
}

function getUserFromTab(PDO $pdo, string $tabId = ''): ?array {
    if ($tabId === '') {
        $tabId = resolveTabId();
    }

    $userId = null;

    if ($tabId !== '' && isset($_SESSION['accounts'][$tabId]['user_id'])) {
        $userId = (int) $_SESSION['accounts'][$tabId]['user_id'];
    } elseif ($tabId !== '' && isset($_SESSION['tabs'][$tabId]['user_id'])) {
        $userId = (int) $_SESSION['tabs'][$tabId]['user_id'];
    } elseif ($tabId === 'default' && isset($_SESSION['user_id'])) {
        $userId = (int) $_SESSION['user_id'];
    }

    if (!$userId) {
        return null;
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :uid LIMIT 1");
    $stmt->execute([':uid' => $userId]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function jsonResponse(array $payload, int $status = 200): void {
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($payload);
    exit;
}

function fetchFullInternProfile(PDO $pdo, int $userId): array {
    $middleExpr = tableHasColumn($pdo, 'users', 'user_middle_name')
        ? 'u.user_middle_name'
        : 'NULL AS user_middle_name';
    $suffixExpr = tableHasColumn($pdo, 'users', 'user_suffix')
        ? 'u.user_suffix'
        : 'NULL AS user_suffix';
    $sexExpr = tableHasColumn($pdo, 'users', 'user_sex')
        ? 'u.user_sex'
        : 'NULL AS user_sex';
    $bdateExpr = tableHasColumn($pdo, 'users', 'user_birthdate')
        ? 'u.user_birthdate'
        : 'NULL AS user_birthdate';
    $picExpr = tableHasColumn($pdo, 'users', 'user_profile_pic')
        ? 'u.user_profile_pic'
        : 'NULL AS user_profile_pic';
    $contactExpr = tableHasColumn($pdo, 'users', 'user_contact_num')
        ? 'u.user_contact_num'
        : 'NULL AS user_contact_num';
    $studentNumExpr = tableHasColumn($pdo, 'interns', 'intern_student_num')
        ? 'i.intern_student_num'
        : 'NULL AS intern_student_num';
    $yearLevelExpr = tableHasColumn($pdo, 'interns', 'intern_year_level')
        ? 'i.intern_year_level'
        : 'NULL AS intern_year_level';

    $stmt = $pdo->prepare("
        SELECT
            u.user_id,
            u.user_email,
            u.user_first_name,
            {$middleExpr},
            u.user_last_name,
            {$suffixExpr},
            {$contactExpr},
            {$sexExpr},
            {$bdateExpr},
            {$picExpr},
            su.schooluser_id,
            su.schooluser_given_id,
            su.profile_photo,
            s.school_name,
            p.program_name,
            i.intern_id,
            {$studentNumExpr},
            {$yearLevelExpr},
            i.intern_birthdate,
            i.intern_gender,
            i.intern_city,
            i.intern_province_or_state,
            i.intern_postal_code,
            i.intern_country
        FROM users u
        LEFT JOIN schoolusers su ON su.user_id = u.user_id
        LEFT JOIN interns i ON i.schooluser_id = su.schooluser_id
        LEFT JOIN programs p ON p.program_id = i.program_id
        LEFT JOIN schools s ON s.school_id = p.school_id
        WHERE u.user_id = :uid
        LIMIT 1
    ");
    $stmt->execute([':uid' => $userId]);
    $row = $stmt->fetch() ?: [];

    if (!empty($row)) {
        if (empty($row['profile_photo']) && !empty($row['user_profile_pic'])) {
            $row['profile_photo'] = $row['user_profile_pic'];
        }
        if (empty($row['schooluser_given_id']) && !empty($row['intern_student_num'])) {
            $row['schooluser_given_id'] = $row['intern_student_num'];
        }
    }

    return $row;
}