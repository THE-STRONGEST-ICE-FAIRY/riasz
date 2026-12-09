<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Manila');

require_once '../../utilities/database/database.php';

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

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'getusertab.php') {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }

    try {
        $pdo = getDbConnection();
        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput ?: '', true);
        if (!is_array($input)) {
            $input = [];
        }

        $action = $_POST['action'] ?? $_GET['action'] ?? $input['action'] ?? '';
        $tabId = resolveTabId($input);

        if ($action === 'logout') {
            $user = getUserFromTab($pdo, $tabId);
            if ($user) {
                logUserAction($pdo, (int) $user['user_id'], 'Logged out of Intern Portal');
            }

            if ($tabId !== '' && isset($_SESSION['accounts'][$tabId])) {
                unset($_SESSION['accounts'][$tabId]);
            }
            if ($tabId !== '' && isset($_SESSION['tabs'][$tabId])) {
                unset($_SESSION['tabs'][$tabId]);
            }
            if (isset($_SESSION['active_tab']) && $_SESSION['active_tab'] === $tabId) {
                unset($_SESSION['active_tab']);
            }
            if (empty($_SESSION['accounts']) && empty($_SESSION['tabs'])) {
                session_unset();
                session_destroy();
            }

            jsonResponse([
                'status'  => 'success',
                'success' => true,
                'message' => 'Logged out',
            ]);
        }

        $user = getUserFromTab($pdo, $tabId);
        if (!$user) {
            jsonResponse([
                'status'  => 'error',
                'error'   => 'Not logged in',
                'message' => 'Not logged in',
            ], 401);
        }

        $userId = (int) $user['user_id'];

        if ($action === 'me') {
            unset($user['user_password']);
            jsonResponse([
                'status' => 'success',
                'user'   => $user,
            ]);
        }

        if ($action === 'profile') {
            $profile = fetchFullInternProfile($pdo, $userId);
            if (!$profile) {
                jsonResponse([
                    'status'  => 'error',
                    'error'   => 'Profile not found',
                    'message' => 'Profile not found',
                ], 404);
            }

            jsonResponse([
                'status'  => 'success',
                'user'    => $profile,
                'profile' => $profile,
            ]);
        }

        if ($action === 'update_profile') {
            $data = array_merge($input, $_POST);
            $pdo->beginTransaction();

            $current = fetchFullInternProfile($pdo, $userId);

            $firstName = trim((string) ($data['first_name'] ?? $data['user_first_name'] ?? $current['user_first_name'] ?? ''));
            $middleName = trim((string) ($data['middle_name'] ?? $data['user_middle_name'] ?? $current['user_middle_name'] ?? ''));
            $lastName = trim((string) ($data['last_name'] ?? $data['user_last_name'] ?? $current['user_last_name'] ?? ''));
            $suffix = trim((string) ($data['suffix'] ?? $data['user_suffix'] ?? $current['user_suffix'] ?? ''));
            $email = trim((string) ($data['email'] ?? $data['user_email'] ?? $current['user_email'] ?? ''));
            $contact = trim((string) ($data['contact_num'] ?? $data['user_contact_num'] ?? $current['user_contact_num'] ?? ''));
            $gender = trim((string) ($data['gender'] ?? $data['user_sex'] ?? $current['user_sex'] ?? ''));
            $birthdateVal = $data['birthdate'] ?? $data['user_birthdate'] ?? $current['user_birthdate'] ?? null;
            $birthdate = ($birthdateVal !== null && trim((string) $birthdateVal) !== '') ? trim((string) $birthdateVal) : null;

            $givenId = trim((string) ($data['school_id'] ?? $data['schooluser_given_id'] ?? $data['intern_student_num'] ?? $current['schooluser_given_id'] ?? ''));
            $city = trim((string) ($data['city'] ?? $data['intern_city'] ?? $current['intern_city'] ?? ''));
            $province = trim((string) ($data['province'] ?? $data['intern_province_or_state'] ?? $current['intern_province_or_state'] ?? ''));
            $postalCode = trim((string) ($data['postal_code'] ?? $data['intern_postal_code'] ?? $current['intern_postal_code'] ?? ''));
            $country = trim((string) ($data['country'] ?? $data['intern_country'] ?? $current['intern_country'] ?? ''));
            $yearLevel = $data['intern_year_level'] ?? $data['year_level'] ?? $current['intern_year_level'] ?? null;

            $uploadedPhotoRelPath = null;
            if (isset($_FILES['profile_photo']) && (int) $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['profile_photo'];
                if ((int) $file['size'] > 10 * 1024 * 1024) {
                    throw new RuntimeException('Profile photo exceeds the 10MB limit.');
                }
                $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file((string) $file['tmp_name']) ?: '';

                if (!in_array($ext, $allowedExts, true) || !in_array($mime, $allowedMimes, true)) {
                    throw new RuntimeException('Unsupported image format.');
                }

                $uploadDir = __DIR__ . '/../../uploads/profilephotos';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
                    throw new RuntimeException('Failed to create profile photo upload directory.');
                }

                $safeName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destPath = $uploadDir . '/' . $safeName;
                if (!move_uploaded_file((string) $file['tmp_name'], $destPath)) {
                    throw new RuntimeException('Failed to save profile photo.');
                }

                $uploadedPhotoRelPath = 'uploads/profilephotos/' . $safeName;
            }

            $userSets = [
                'user_first_name = :fname',
                'user_last_name = :lname',
                'user_email = :email',
            ];
            if (tableHasColumn($pdo, 'users', 'user_contact_num')) {
                $userSets[] = 'user_contact_num = :contact';
            }
            $userParams = [
                ':fname'   => $firstName,
                ':lname'   => $lastName,
                ':email'   => $email,
                ':uid'     => $userId,
            ];

            if (tableHasColumn($pdo, 'users', 'user_contact_num')) {
                $userParams[':contact'] = $contact;
            }
            if (tableHasColumn($pdo, 'users', 'user_middle_name')) {
                $userSets[] = 'user_middle_name = :mname';
                $userParams[':mname'] = $middleName;
            }
            if (tableHasColumn($pdo, 'users', 'user_suffix')) {
                $userSets[] = 'user_suffix = :suffix';
                $userParams[':suffix'] = $suffix;
            }
            if (tableHasColumn($pdo, 'users', 'user_sex')) {
                $userSets[] = 'user_sex = :sex';
                $userParams[':sex'] = $gender;
            }
            if (tableHasColumn($pdo, 'users', 'user_birthdate')) {
                $userSets[] = 'user_birthdate = :bdate';
                $userParams[':bdate'] = $birthdate;
            }
            if ($uploadedPhotoRelPath !== null && tableHasColumn($pdo, 'users', 'user_profile_pic')) {
                $userSets[] = 'user_profile_pic = :pic';
                $userParams[':pic'] = $uploadedPhotoRelPath;
            }

            $stmtUser = $pdo->prepare("UPDATE users SET " . implode(', ', $userSets) . " WHERE user_id = :uid");
            $stmtUser->execute($userParams);

            if (!empty($current['schooluser_id'])) {
                if ($uploadedPhotoRelPath !== null) {
                    $stmtSu = $pdo->prepare("
                        UPDATE schoolusers
                        SET schooluser_given_id = :gid, profile_photo = :photo
                        WHERE user_id = :uid
                    ");
                    $stmtSu->execute([
                        ':gid'   => $givenId,
                        ':photo' => $uploadedPhotoRelPath,
                        ':uid'   => $userId,
                    ]);
                } else {
                    $stmtSu = $pdo->prepare("
                        UPDATE schoolusers
                        SET schooluser_given_id = :gid
                        WHERE user_id = :uid
                    ");
                    $stmtSu->execute([
                        ':gid' => $givenId,
                        ':uid' => $userId,
                    ]);
                }

                $stmtIntern = $pdo->prepare("
                    UPDATE interns
                    SET
                        intern_birthdate = :bdate,
                        intern_gender = :gender,
                        intern_city = :city,
                        intern_province_or_state = :prov,
                        intern_postal_code = :postal,
                        intern_country = :country
                    WHERE schooluser_id = :suid
                ");
                $stmtIntern->execute([
                    ':bdate'   => $birthdate,
                    ':gender'  => $gender,
                    ':city'    => $city,
                    ':prov'    => $province,
                    ':postal'  => $postalCode,
                    ':country' => $country,
                    ':suid'    => (int) $current['schooluser_id'],
                ]);

                if ($yearLevel !== null && trim((string) $yearLevel) !== '') {
                    try {
                        $stmtYl = $pdo->prepare("UPDATE interns SET intern_year_level = :yl WHERE schooluser_id = :suid");
                        $stmtYl->execute([':yl' => (int) $yearLevel, ':suid' => (int) $current['schooluser_id']]);
                    } catch (Throwable $e) {
                        error_log('Optional intern_year_level update skipped: ' . $e->getMessage());
                    }
                }
            }

            logUserAction($pdo, $userId, 'Updated personal profile details');
            $pdo->commit();

            jsonResponse([
                'status'  => 'success',
                'success' => true,
                'message' => 'Profile updated successfully',
            ]);
        }

        jsonResponse(['status' => 'error', 'error' => 'Invalid action'], 400);
    } catch (RuntimeException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse([
            'status'  => 'error',
            'error'   => $e->getMessage(),
            'message' => $e->getMessage(),
        ], 400);
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('getusertab.php error: ' . $e->getMessage());
        jsonResponse([
            'status'  => 'error',
            'error'   => 'An unexpected server error occurred.',
            'message' => 'An unexpected server error occurred.',
        ], 500);
    }
}