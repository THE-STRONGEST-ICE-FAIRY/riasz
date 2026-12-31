<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

/**
 * officer_users.php — the officer's read-only user directory + self-edit.
 *
 * Session shape (from helpers.php → establish_session()):
 *   $_SESSION['accounts'][$tabId] = ['user_id' => N, 'login_at' => …]
 *   $_SESSION['active_tab']       = $tabId      // last tab that logged in
 *
 * Each browser tab has its own $tabId stored in sessionStorage by app.js.
 * The officer page sends that tabId with every request (see officer_scripts.js),
 * so the server can resolve *this* tab's account instead of whichever tab
 * happened to log in most recently.
 */

require_once __DIR__ . '/../login/includes/bootstrap.php';
require_once __DIR__ . '/../login/includes/db.php';

if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');

function ou_fail(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg, 'error' => $msg]);
    exit;
}

function ou_has_col(PDO $pdo, string $table, string $column): bool {
    return function_exists('tableHasColumn') && tableHasColumn($pdo, $table, $column);
}

/**
 * Resolve the current tab's user.
 *
 * Priority:
 *   1. Explicit tabId in the request (sent by officer_scripts.js).
 *      — If the tabId is present but not in $_SESSION['accounts'], the tab's
 *        session has expired / was never established. Return null AND flag it
 *        so the caller can say "please sign in again" instead of silently
 *        falling back to another tab's account.
 *   2. $_SESSION['active_tab'] (only when no tabId was sent).
 *   3. Single-entry $_SESSION['accounts'] (only when no tabId was sent).
 *   4. Legacy top-level keys.
 *
 * Returns the user row, or null. On null, check $GLOBALS['OU_AUTH_REASON']
 * for why (used by the caller to pick the right HTTP message).
 */
function ou_current_user(PDO $pdo, array $data) {
    $GLOBALS['OU_AUTH_REASON'] = '';
    $candidates = [];

    $explicitTab = '';
    if (!empty($data['tabId']) && is_string($data['tabId'])) {
        $explicitTab = $data['tabId'];
    }

    if ($explicitTab !== '') {
        if (!empty($_SESSION['accounts'][$explicitTab]['user_id'])) {
            $candidates[] = (int) $_SESSION['accounts'][$explicitTab]['user_id'];
        } else {
            // Explicit tabId + no matching account = tab's session expired.
            $GLOBALS['OU_AUTH_REASON'] = 'tab_expired';
            return null;
        }
    } else {
        // No tabId sent — legacy / non-tab-aware client. Fall back to active_tab,
        // then single-account, then legacy keys.
        if (!empty($_SESSION['active_tab']) && is_array($_SESSION['accounts'] ?? null)) {
            $activeTab = (string) $_SESSION['active_tab'];
            if (!empty($_SESSION['accounts'][$activeTab]['user_id'])) {
                $candidates[] = (int) $_SESSION['accounts'][$activeTab]['user_id'];
            }
        }
        if (!empty($_SESSION['accounts']) && is_array($_SESSION['accounts'])) {
            $entries = array_values(array_filter($_SESSION['accounts'], static function ($v) {
                return is_array($v) && !empty($v['user_id']);
            }));
            if (count($entries) === 1) {
                $candidates[] = (int) $entries[0]['user_id'];
            }
        }
        foreach (['user_id', 'active_user_id', 'officer_id', 'admin_id', 'auth_user_id'] as $k) {
            if (!empty($_SESSION[$k])) $candidates[] = (int) $_SESSION[$k];
        }
        if (!empty($_SESSION['user']['user_id'])) {
            $candidates[] = (int) $_SESSION['user']['user_id'];
        }
    }

    $candidates = array_values(array_unique(array_filter($candidates)));
    if (!$candidates) {
        if ($GLOBALS['OU_AUTH_REASON'] === '') $GLOBALS['OU_AUTH_REASON'] = 'no_session';
        return null;
    }

    $where = 'user_id = ?' . (ou_has_col($pdo, 'users', 'user_is_archived') ? ' AND user_is_archived = 0' : '');
    $st = $pdo->prepare("SELECT * FROM users WHERE {$where} LIMIT 1");

    foreach ($candidates as $uid) {
        try {
            $st->execute([$uid]);
            $u = $st->fetch();
            if ($u) return $u;
        } catch (\Throwable $ignored) {}
    }
    $GLOBALS['OU_AUTH_REASON'] = 'user_not_found';
    return null;
}

function ou_norm_role(string $role): string {
    if (function_exists('normalize_role')) {
        try { return (string) normalize_role($role); } catch (\Throwable $ignored) {}
    }
    return strtolower(trim($role));
}

try {
    if (!isset($conn) || !($conn instanceof PDO)) {
        throw new \RuntimeException('Database connection ($conn) was not provided by login/includes/db.php.');
    }
    $pdo = $conn;

    $raw  = file_get_contents('php://input');
    $body = json_decode($raw ?: '', true);
    if (!is_array($body)) $body = [];
    $data = array_merge($_GET, $_POST, $body);

    $me = ou_current_user($pdo, $data);
    if (!$me) {
        $reason = $GLOBALS['OU_AUTH_REASON'] ?? '';
        if ($reason === 'tab_expired') {
            ou_fail('This tab\'s session has expired. Please sign in again.', 401);
        }
        ou_fail('Not authenticated.', 401);
    }

    $rawRole  = (string) ($me['user_role'] ?? '');
    $normRole = ou_norm_role($rawRole);
    if ($normRole !== 'officer') {
        // The signed-in tab is not an officer. Surface the role so the officer
        // knows which tab/account needs to sign out and sign back in.
        ou_fail(
            'This tab is signed in as "' . ($rawRole !== '' ? $rawRole : 'unknown') . '". ' .
            'The masterlist endpoint is officer-only. Sign in as an officer on this tab.',
            403
        );
    }

    $action = (string) ($data['action'] ?? 'list');

    if ($action === 'list') {
        $uCols = ['u.user_id', 'u.user_first_name', 'u.user_last_name', 'u.user_email', 'u.user_role'];
        $uCols[] = ou_has_col($pdo, 'users', 'user_is_archived')   ? 'u.user_is_archived'   : '0 AS user_is_archived';
        $uCols[] = ou_has_col($pdo, 'users', 'user_date_created')  ? 'u.user_date_created'  : 'NULL AS user_date_created';

        $suCols = [];
        $suCols[] = ou_has_col($pdo, 'schoolusers', 'schooluser_given_id') ? 'su.schooluser_given_id' : 'NULL AS schooluser_given_id';
        $suCols[] = ou_has_col($pdo, 'schoolusers', 'schooluser_password') ? 'su.schooluser_password' : 'NULL AS schooluser_password';
        $suCols[] = ou_has_col($pdo, 'schoolusers', 'profile_photo')       ? 'su.profile_photo'       : 'NULL AS profile_photo';

        $sql = 'SELECT ' . implode(', ', array_merge($uCols, $suCols)) . ',
                       COALESCE(s1.school_name, s2.school_name) AS school_name,
                       p.program_name
                  FROM users u
                  LEFT JOIN schoolusers su ON su.user_id = u.user_id
                  LEFT JOIN executivedirectors ed ON ed.schooluser_id = su.schooluser_id
                  LEFT JOIN schools s1 ON s1.school_id = ed.school_id
                  LEFT JOIN programdirectors pd ON pd.schooluser_id = su.schooluser_id
                  LEFT JOIN programs p ON p.program_id = pd.program_id
                  LEFT JOIN schools s2 ON s2.school_id = p.school_id
                 WHERE u.user_role IN (\'admin\',\'officer\',\'program\',\'executive\')
                 ORDER BY u.user_id DESC';

        $st = $pdo->query($sql);
        $users = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int) $row['user_id'];
            if (isset($users[$id])) continue;
            $users[$id] = [
                'id'            => $id,
                'first_name'    => (string) $row['user_first_name'],
                'last_name'     => (string) $row['user_last_name'],
                'email'         => (string) $row['user_email'],
                'role'          => (string) ($row['user_role'] ?? ''),
                'archived'      => !empty($row['user_is_archived']),
                'has_password'  => !empty($row['schooluser_password']),
                'is_self'       => ($id === (int) $me['user_id']),
                'created'       => $row['user_date_created'],
                'given_id'      => $row['schooluser_given_id'],
                'school'        => $row['school_name'],
                'program'       => $row['program_name'],
                'profile_photo' => $row['profile_photo'],
            ];
        }
        echo json_encode(['success' => true, 'users' => array_values($users)]);
        exit;
    }

    if ($action === 'me') {
        $cols = ['u.user_id', 'u.user_first_name', 'u.user_last_name', 'u.user_email'];
        $cols[] = ou_has_col($pdo, 'users', 'user_contact_num')           ? 'u.user_contact_num'           : 'NULL AS user_contact_num';
        $cols[] = ou_has_col($pdo, 'schoolusers', 'schooluser_given_id')  ? 'su.schooluser_given_id'       : 'NULL AS schooluser_given_id';
        $cols[] = ou_has_col($pdo, 'schoolusers', 'profile_photo')        ? 'su.profile_photo'             : 'NULL AS profile_photo';

        $st = $pdo->prepare(
            'SELECT ' . implode(', ', $cols) . '
               FROM users u
               LEFT JOIN schoolusers su ON su.user_id = u.user_id
              WHERE u.user_id = ? LIMIT 1'
        );
        $st->execute([(int) $me['user_id']]);
        $row = $st->fetch();
        echo json_encode(['success' => true, 'user' => [
            'user_id'             => (int) $row['user_id'],
            'user_first_name'     => $row['user_first_name'],
            'user_last_name'      => $row['user_last_name'],
            'user_email'          => $row['user_email'],
            'user_contact_num'    => $row['user_contact_num'] ?? '',
            'schooluser_given_id' => $row['schooluser_given_id'] ?? '',
            'profile_photo'       => $row['profile_photo'] ?? null,
        ]]);
        exit;
    }

    if ($action === 'update_self') {
        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName  = trim((string) ($data['last_name'] ?? ''));
        $email     = trim((string) ($data['email'] ?? ''));
        $givenId   = trim((string) ($data['schooluser_given_id'] ?? ''));
        $contact   = trim((string) ($data['contact_num'] ?? ''));

        if ($firstName === '' || $lastName === '') ou_fail('Please provide your first and last name.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) ou_fail('Please enter a valid email address.');

        $photoRel = null;
        if (isset($_FILES['profile_photo']) && (int) ($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_photo'];
            if ((int) $file['size'] > 10 * 1024 * 1024) ou_fail('Photo exceeds the 10MB limit.');
            $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','gif','webp'], true)) ou_fail('Unsupported image format.');
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file((string) $file['tmp_name']) ?: '';
            if (!in_array($mime, ['image/jpeg','image/png','image/gif','image/webp'], true)) ou_fail('Invalid image file.');
            $dir = __DIR__ . '/../../uploads/profilephotos';
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) ou_fail('Could not create upload directory.');
            $name = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) ou_fail('Could not save photo.');
            $photoRel = 'uploads/profilephotos/' . $name;
        }

        if ($givenId !== '' && ou_has_col($pdo, 'schoolusers', 'schooluser_given_id')) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM schoolusers WHERE schooluser_given_id = ? AND user_id <> ?');
            $chk->execute([$givenId, (int) $me['user_id']]);
            if ((int) $chk->fetchColumn() > 0) ou_fail('That Given ID is already in use by another user.', 409);
        }

        $pdo->beginTransaction();
        try {
            $sets   = ['user_first_name = :fn', 'user_last_name = :ln', 'user_email = :em'];
            $params = [':fn' => $firstName, ':ln' => $lastName, ':em' => $email, ':uid' => (int) $me['user_id']];
            if (ou_has_col($pdo, 'users', 'user_contact_num')) {
                $sets[] = 'user_contact_num = :cn';
                $params[':cn'] = $contact;
            }
            if ($photoRel !== null && ou_has_col($pdo, 'users', 'user_profile_pic')) {
                $sets[] = 'user_profile_pic = :pic';
                $params[':pic'] = $photoRel;
            }
            $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE user_id = :uid')->execute($params);

            $suSets   = [];
            $suParams = [':uid' => (int) $me['user_id']];
            if (ou_has_col($pdo, 'schoolusers', 'schooluser_given_id')) {
                $suSets[] = 'schooluser_given_id = :gid';
                $suParams[':gid'] = $givenId;
            }
            if ($photoRel !== null && ou_has_col($pdo, 'schoolusers', 'profile_photo')) {
                $suSets[] = 'profile_photo = :pic';
                $suParams[':pic'] = $photoRel;
            }
            if ($suSets) {
                $pdo->prepare('UPDATE schoolusers SET ' . implode(', ', $suSets) . ' WHERE user_id = :uid')->execute($suParams);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        echo json_encode([
            'success'       => true,
            'message'       => 'Profile updated.',
            'profile_photo' => $photoRel,
        ]);
        exit;
    }

    ou_fail('Unknown action.');
} catch (\Throwable $e) {
    error_log('officer_users.php error: ' . $e->getMessage());
    ou_fail('Server error: ' . $e->getMessage(), 500);
}