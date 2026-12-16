<?php
$debug = true;
ini_set('display_errors', $debug ? 1 : 0);
error_reporting(E_ALL);

require __DIR__ . '/../require_admin.php';

header('Content-Type: application/json; charset=utf-8');

function fail($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Method not allowed.', 405);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$mode = $input['mode'] ?? '';
$rows = $input['rows'] ?? [];
if (!is_array($rows) || empty($rows)) fail('No valid rows provided for bulk insertion.');

try {
    $conn->beginTransaction();

    if ($mode === 'schools') {
        $count = 0;
        foreach ($rows as $idx => $r) {
            $schoolName = trim($r['school_name'] ?? '');
            $progName   = trim($r['program_name'] ?? '');
            if ($schoolName === '') throw new Exception("Row #" . ($idx + 1) . ": School name is required.");

            $stmt = $conn->prepare("SELECT school_id FROM schools WHERE school_name = ?");
            $stmt->execute([$schoolName]);
            $schoolId = $stmt->fetchColumn();
            if (!$schoolId) {
                $conn->prepare("INSERT INTO schools (school_name) VALUES (?)")->execute([$schoolName]);
                $schoolId = $conn->lastInsertId();
            }
            if ($progName !== '') {
                $dup = $conn->prepare("SELECT COUNT(*) FROM programs WHERE program_name = ? AND school_id = ?");
                $dup->execute([$progName, $schoolId]);
                if ((int)$dup->fetchColumn() === 0) {
                    $conn->prepare("INSERT INTO programs (program_name, school_id) VALUES (?, ?)")
                         ->execute([$progName, $schoolId]);
                }
            }
            $count++;
        }
        $conn->commit();
        admin_log($conn, (int)$ADMIN['user_id'], 'admin:bulk_import_schools', ['count' => $count]);
        echo json_encode(['success' => true, 'message' => "Successfully added $count school/program row(s)."]);
        exit;
    }

    if ($mode === 'users') {
        $count = 0;
        $created = [];   // [ ['user_id'=>…, 'email'=>…, 'first'=>…, 'token'=>…] ]
        foreach ($rows as $idx => $r) {
            $rowNum = $idx + 1;
            $first      = trim($r['first_name'] ?? '');
            $last       = trim($r['last_name'] ?? '');
            $email      = trim($r['email'] ?? '');
            $givenId    = trim($r['given_id'] ?? '');
            $role       = trim(strtolower($r['role'] ?? ''));
            $schoolName = trim($r['school_name'] ?? '');
            $progName   = trim($r['program_name'] ?? '');

            if ($first === '' || $last === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || $givenId === '' || !in_array($role, ['officer', 'program', 'executive'], true)) {
                throw new Exception("Row #$rowNum has invalid or incomplete user fields.");
            }

            $conn->prepare("SELECT COUNT(*) FROM users WHERE user_email = ?")->execute([$email]);
            if ((int)$conn->query("SELECT COUNT(*) FROM users WHERE user_email = " . $conn->quote($email))->fetchColumn() > 0) {
                throw new Exception("Row #$rowNum: Email '$email' already exists.");
            }
            $conn->prepare("SELECT COUNT(*) FROM schoolusers WHERE schooluser_given_id = ?")->execute([$givenId]);
            if ((int)$conn->query("SELECT COUNT(*) FROM schoolusers WHERE schooluser_given_id = " . $conn->quote($givenId))->fetchColumn() > 0) {
                throw new Exception("Row #$rowNum: Given ID '$givenId' already exists.");
            }

            $conn->prepare("INSERT INTO users (user_first_name, user_last_name, user_email, user_role) VALUES (?, ?, ?, ?)")
                 ->execute([$first, $last, $email, $role]);
            $userId = $conn->lastInsertId();

            $conn->prepare("INSERT INTO schoolusers (user_id, schooluser_given_id, schooluser_password) VALUES (?, ?, NULL)")
                 ->execute([$userId, $givenId]);
            $schooluserId = $conn->lastInsertId();

            if ($role === 'executive') {
                if ($schoolName === '' || strtolower($schoolName) === 'n/a') throw new Exception("Row #$rowNum: School is required for Executive Director.");
                $conn->prepare("SELECT school_id FROM schools WHERE school_name = ?")->execute([$schoolName]);
                $schoolId = $conn->query("SELECT school_id FROM schools WHERE school_name = " . $conn->quote($schoolName))->fetchColumn();
                if (!$schoolId) {
                    $conn->prepare("INSERT INTO schools (school_name) VALUES (?)")->execute([$schoolName]);
                    $schoolId = $conn->lastInsertId();
                }
                $conn->prepare("INSERT INTO executivedirectors (schooluser_id, school_id) VALUES (?, ?)")
                     ->execute([$schooluserId, $schoolId]);
            } elseif ($role === 'program') {
                if ($schoolName === '' || strtolower($schoolName) === 'n/a'
                    || $progName === '' || strtolower($progName) === 'n/a') {
                    throw new Exception("Row #$rowNum: School and Program are required for Program Director.");
                }
                $schoolId = $conn->query("SELECT school_id FROM schools WHERE school_name = " . $conn->quote($schoolName))->fetchColumn();
                if (!$schoolId) {
                    $conn->prepare("INSERT INTO schools (school_name) VALUES (?)")->execute([$schoolName]);
                    $schoolId = $conn->lastInsertId();
                }
                $progId = $conn->query("SELECT program_id FROM programs WHERE program_name = " . $conn->quote($progName) . " AND school_id = " . (int)$schoolId)->fetchColumn();
                if (!$progId) {
                    $conn->prepare("INSERT INTO programs (program_name, school_id) VALUES (?, ?)")
                         ->execute([$progName, $schoolId]);
                    $progId = $conn->lastInsertId();
                }
                $conn->prepare("INSERT INTO programdirectors (schooluser_id, program_id) VALUES (?, ?)")
                     ->execute([$schooluserId, $progId]);
            }

            $token = bin2hex(random_bytes(32));
            $conn->prepare("INSERT INTO passwordresets (schooluser_id, passreset_token, passreset_date_created, passreset_date_expiry, passreset_is_used) VALUES (?, ?, NOW(), ?, 0)")
                 ->execute([$schooluserId, hash('sha256', $token), date("Y-m-d H:i:s", strtotime("+24 hours"))]);

            $created[] = ['user_id' => (int)$userId, 'email' => $email, 'first' => $first, 'token' => $token];
            $count++;
        }
        $conn->commit();
        admin_log($conn, (int)$ADMIN['user_id'], 'admin:bulk_create_users', ['count' => $count, 'user_ids' => array_column($created, 'user_id')]);

        // Send reset emails after commit; failures don't undo the users.
        $mailsSent = 0; $mailsFailed = 0;
        foreach ($created as $u) {
            $link     = app_url('reset.php', ['token' => $u['token']]);
            $safeName = e($u['first']);
            $safeLink = e($link);
            $ok = send_mail(
                $u['email'],
                'Create Your Password',
                "<h3>Welcome, {$safeName}</h3><p>Click below to set your password:</p>"
                . "<p><a href='{$safeLink}'>{$safeLink}</a></p><p>This link expires in 24 hours.</p>",
                "Welcome, {$u['first']}. Set your password here: {$link}\nThis link expires in 24 hours."
            );
            $ok ? $mailsSent++ : $mailsFailed++;
        }

        $msg = "Successfully added $count user(s).";
        if ($mailsFailed > 0) {
            $msg .= " $mailsFailed password email(s) could not be sent — use the Reset Password action on those users.";
        }
        echo json_encode(['success' => true, 'message' => $msg]);
        exit;
    }

    fail('Unknown bulk mode.');
} catch (Throwable $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    error_log($e->getMessage());
    fail($debug ? $e->getMessage() : 'An error occurred during bulk processing.');
}