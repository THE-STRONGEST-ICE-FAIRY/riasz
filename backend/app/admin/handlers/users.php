<?php
$debug = true;
ini_set('display_errors', $debug ? 1 : 0);
error_reporting(E_ALL);

require __DIR__ . '/../require_admin.php';

$ADMIN_ID = (int) $ADMIN['user_id'];

header('Content-Type: text/plain; charset=utf-8');

function fail($message, $code = 400) {
    http_response_code($code);
    echo $message;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail('Method not allowed.', 405);
}

$action = $_POST['action'] ?? '';

function idsFromPost(): array {
    $raw = $_POST['ids'] ?? [];
    if (!is_array($raw)) $raw = [$raw];
    $ids = array_values(array_unique(array_filter(array_map('intval', $raw), fn($i) => $i > 0)));
    if (!$ids) fail('No users selected.');
    if (count($ids) > 500) fail('Too many users selected at once.');
    return $ids;
}

function adminIdsAmong(PDO $conn, array $ids): array {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $st = $conn->prepare("SELECT user_id FROM users WHERE user_role = 'admin' AND user_id IN ($ph)");
    $st->execute($ids);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function guardAdminRemoval(PDO $conn, array $ids, $actorId, $verb): void {
    if (in_array($actorId, $ids, true)) {
        fail("You can't $verb your own account.", 409);
    }
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $st = $conn->prepare("SELECT COUNT(*) FROM users WHERE user_role = 'admin' AND user_is_archived = 0 AND user_id NOT IN ($ph)");
    $st->execute($ids);
    if ((int) $st->fetchColumn() < 1) {
        fail('There must always be at least one active admin.', 409);
    }
}

/**
 * Validates + saves an uploaded profile picture.
 * Returns the new filename (e.g. "1796216751_chara_haruka3 - Copy.jpg") or throws RuntimeException.
 */
function saveUploadedProfilePicture(array $file, string $uploadDir): string {
    if (!isset($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('No file uploaded.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Profile picture upload failed (code ' . $file['error'] . ').');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Profile picture must be 5 MB or smaller.');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Profile picture must be a JPG, PNG, GIF, or WebP image.');
    }

    // Belt-and-suspenders: make sure GD can read it as an image.
    if (@getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Profile picture is not a valid image.');
    }

    if (!is_dir($uploadDir)) {
        if (!@mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Could not create upload directory.');
        }
    }

    $ext = $allowed[$mime];
    $originalName = pathinfo($file['name'] ?? '', PATHINFO_FILENAME);
    $originalName = preg_replace('/[^A-Za-z0-9 ._-]+/u', '_', $originalName);
    $originalName = trim($originalName);
    if ($originalName === '') $originalName = 'profile';

    $baseName = time() . '_' . $originalName;
    $filename = $baseName . '.' . $ext;
    $i = 1;
    while (file_exists(rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $filename)) {
        $filename = $baseName . '_' . $i . '.' . $ext;
        $i++;
    }

    $dest = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Could not save the profile picture.');
    }

    return $filename;
}

try {
    switch ($action) {

        case 'create_user': {
            // ---- validation (from createuser.php) ----
            $first    = trim($_POST['user_first_name'] ?? '');
            $last     = trim($_POST['user_last_name'] ?? '');
            $email    = trim($_POST['user_email'] ?? '');
            $role     = $_POST['user_role'] ?? '';
            $given    = trim($_POST['schooluser_given_id'] ?? '');
            $schoolId = (int)($_POST['school_id'] ?? 0);
            $progId   = (int)($_POST['program_id'] ?? 0);

            if ($first === '' || $last === '' || $given === '') fail('Please fill in all required fields.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL))     fail('Please enter a valid email address.');
            if (!in_array($role, ['officer', 'program', 'executive', 'admin'], true)) fail('Invalid role.');

            if ($role === 'admin') {
                if (($_POST['confirm_admin'] ?? '') !== '1') fail('Creating an admin must be confirmed.');
                if (!email_domain_allowed(strtolower($email))) {
                    fail('Admin emails must use ' . allowed_domains_text() . ', otherwise they cannot sign in.');
                }
            }
            if ($role === 'executive' && $schoolId <= 0) fail('Please select a school for the executive.');
            if ($role === 'program'   && $progId   <= 0) fail('Please select a program for the program director.');

            $conn->beginTransaction();
            try {
                $conn->prepare("INSERT INTO users (user_first_name, user_last_name, user_email, user_role) VALUES (?, ?, ?, ?)")
                     ->execute([$first, $last, $email, $role]);
                $userId = $conn->lastInsertId();

                $conn->prepare("INSERT INTO schoolusers (user_id, schooluser_given_id, schooluser_password) VALUES (?, ?, ?)")
                     ->execute([$userId, $given, null]);
                $schooluserId = $conn->lastInsertId();

                if ($role === 'executive') {
                    $conn->prepare("INSERT INTO executivedirectors (schooluser_id, school_id) VALUES (?, ?)")
                         ->execute([$schooluserId, $schoolId]);
                } elseif ($role === 'program') {
                    $conn->prepare("INSERT INTO programdirectors (schooluser_id, program_id) VALUES (?, ?)")
                         ->execute([$schooluserId, $progId]);
                }

                $token = bin2hex(random_bytes(32));
                $conn->prepare("INSERT INTO passwordresets (schooluser_id, passreset_token, passreset_date_created, passreset_date_expiry, passreset_is_used) VALUES (?, ?, NOW(), ?, 0)")
                     ->execute([$schooluserId, hash('sha256', $token), date("Y-m-d H:i:s", strtotime("+24 hours"))]);

                $conn->commit();
            } catch (Throwable $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                throw $e;
            }

            admin_log($conn, $ADMIN_ID, 'admin:create_user', ['user_id' => (int)$userId, 'email' => $email, 'role' => $role]);

            // Send email after commit.
            $link     = app_url('reset.php', ['token' => $token]);
            $safeName = e($first);
            $safeLink = e($link);
            $sent = send_mail(
                $email,
                'Create Your Password',
                "<h3>Welcome, {$safeName}</h3><p>Click below to set your password:</p>"
                . "<p><a href='{$safeLink}'>{$safeLink}</a></p><p>This link expires in 24 hours.</p>",
                "Welcome, {$first}. Set your password here: {$link}\nThis link expires in 24 hours."
            );
            echo $sent
                ? 'User created and email sent.'
                : 'User created, but the email could not be sent. Please resend the password link manually.';
            break;
        }

        case 'archive_users':
        case 'restore_users': {
            $ids  = idsFromPost();
            $flag = $action === 'archive_users' ? 1 : 0;
            if ($flag) guardAdminRemoval($conn, $ids, $ADMIN_ID, 'archive');
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $conn->prepare("UPDATE users SET user_is_archived = ? WHERE user_id IN ($ph)")
                 ->execute(array_merge([$flag], $ids));
            admin_log($conn, $ADMIN_ID, 'admin:' . $action, ['ids' => $ids]);
            echo count($ids) . ($flag ? ' user(s) archived.' : ' user(s) restored.');
            break;
        }

        case 'delete_users': {
            $ids = idsFromPost();
            guardAdminRemoval($conn, $ids, $ADMIN_ID, 'delete');
            if (adminIdsAmong($conn, $ids)) {
                fail("Admin accounts can't be deleted. Archive them instead so the history is kept.", 409);
            }

            // Preserve internship/supervision history: block deletion if the user has
            // any actual internship records. Profile-only rows in `interns` / `supervisors`
            // are fine to cascade-delete along with the user.
            $ph = implode(',', array_fill(0, count($ids), '?'));

            $st = $conn->prepare(
                "SELECT COUNT(*) FROM internships
                 WHERE intern_id IN (
                           SELECT i.intern_id
                           FROM interns i
                           JOIN schoolusers su ON su.schooluser_id = i.schooluser_id
                           WHERE su.user_id IN ($ph)
                       )
                    OR supervisor_id IN (
                           SELECT s.supervisor_id
                           FROM supervisors s
                           WHERE s.user_id IN ($ph)
                       )"
            );
            $st->execute(array_merge($ids, $ids));
            if ((int) $st->fetchColumn() > 0) {
                fail('This user has internship records and cannot be deleted. Archive them instead so the history is kept.', 409);
            }

            // Clean up profile picture files before deleting rows.
            // uploads/ is at project root (sibling of backend/), so 4 ups from handlers/.
            $uploadDir = __DIR__ . '/../../../../uploads/profilephotos/';
            $picStmt = $conn->prepare("SELECT profile_photo FROM schoolusers WHERE user_id IN ($ph)");
            $picStmt->execute($ids);
            $picFiles = array_filter($picStmt->fetchAll(PDO::FETCH_COLUMN));

            $conn->beginTransaction();
            try {
                foreach ($ids as $uid) {
                    $s = $conn->prepare("SELECT schooluser_id FROM schoolusers WHERE user_id = ?");
                    $s->execute([$uid]);
                    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $suid) {
                        foreach (['passwordresets', 'onetimepasswords', 'executivedirectors', 'programdirectors'] as $table) {
                            $conn->prepare("DELETE FROM $table WHERE schooluser_id = ?")->execute([$suid]);
                        }
                    }
                    $conn->prepare("DELETE FROM schoolusers WHERE user_id = ?")->execute([$uid]);
                    $conn->prepare("DELETE FROM users WHERE user_id = ?")->execute([$uid]);
                }
                $conn->commit();
            } catch (PDOException $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                throw $e;
            }

            foreach ($picFiles as $pf) {
                @unlink(rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $pf);
            }

            admin_log($conn, $ADMIN_ID, 'admin:delete_users', ['ids' => $ids]);
            echo count($ids) . ' user(s) deleted.';
            break;
        }

        case 'edit_user': {
            $id    = (int)($_POST['user_id'] ?? 0);
            $first = trim($_POST['first_name'] ?? '');
            $last  = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $given = isset($_POST['schooluser_given_id']) ? trim($_POST['schooluser_given_id']) : null;

            if ($id <= 0 || $first === '' || $last === '') fail('Please fill in all fields.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Please enter a valid email address.');

            $targetIsAdmin = in_array($id, adminIdsAmong($conn, [$id]), true);
            if ($targetIsAdmin) {
                if ($id !== $ADMIN_ID) fail('An admin account can only be edited by that admin.', 409);
                if (!email_domain_allowed(strtolower($email))) {
                    fail('Admin emails must use ' . allowed_domains_text() . ', otherwise they cannot sign in.');
                }
            }

            if ($given !== null && $given !== '') {
                $chk = $conn->prepare("SELECT COUNT(*) FROM schoolusers WHERE schooluser_given_id = ? AND user_id <> ?");
                $chk->execute([$given, $id]);
                if ((int)$chk->fetchColumn() > 0) fail('That Given ID is already in use by another user.', 409);
            }

            // ---- Profile picture handling ----
            // uploads/ is at project root (sibling of backend/), so 4 ups from handlers/.
            $uploadDir = __DIR__ . '/../../../../uploads/profilephotos/';
            $removePicture = ($_POST['remove_picture'] ?? '') === '1';
            $hasNewFile = isset($_FILES['profile_picture'])
                && ($_FILES['profile_picture']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
                && !empty($_FILES['profile_picture']['name']);

            // Snapshot the old filename so we can delete it after a successful commit.
            $oldStmt = $conn->prepare("SELECT profile_photo FROM schoolusers WHERE user_id = ?");
            $oldStmt->execute([$id]);
            $oldFile = $oldStmt->fetchColumn() ?: null;

            $savedNewFile = null;
            if ($hasNewFile) {
                try {
                    $savedNewFile = saveUploadedProfilePicture($_FILES['profile_picture'], $uploadDir);
                } catch (RuntimeException $re) {
                    fail($re->getMessage());
                }
            }

            $conn->beginTransaction();
            try {
                $conn->prepare("UPDATE users SET user_first_name = ?, user_last_name = ?, user_email = ? WHERE user_id = ?")
                     ->execute([$first, $last, $email, $id]);
                if ($given !== null && $given !== '') {
                    $conn->prepare("UPDATE schoolusers SET schooluser_given_id = ? WHERE user_id = ?")
                         ->execute([$given, $id]);
                }

                if ($savedNewFile !== null) {
                    $conn->prepare("UPDATE schoolusers SET profile_photo = ? WHERE user_id = ?")
                         ->execute([$savedNewFile, $id]);
                } elseif ($removePicture) {
                    $conn->prepare("UPDATE schoolusers SET profile_photo = NULL WHERE user_id = ?")
                         ->execute([$id]);
                }

                $conn->commit();
            } catch (PDOException $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                if ($savedNewFile !== null) {
                    @unlink(rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $savedNewFile);
                }
                throw $e;
            }

            // Delete the previous picture if it was replaced or explicitly removed.
            if ($oldFile !== null && ($savedNewFile !== null || $removePicture)) {
                @unlink(rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $oldFile);
            }

            admin_log($conn, $ADMIN_ID, 'admin:edit_user', ['user_id' => $id]);
            echo 'User updated.';
            break;
        }

        default:
            fail('Unknown action.', 404);
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $msg = $e->getMessage();
        if (stripos($msg, 'foreign key') !== false
            || stripos($msg, 'Cannot delete or update a parent row') !== false) {
            error_log($msg);
            fail('Cannot delete: this user is still referenced by other records. Archive them instead.', 409);
        }
        if (stripos($msg, 'schooluser_given_id') !== false) {
            fail('That Given ID is already in use by another user.', 409);
        }
        fail($debug ? 'Integrity error: ' . $msg
                    : 'A user with that email or given ID already exists.', 409);
    }
    error_log($e->getMessage());
    fail($debug ? 'Database error: ' . $e->getMessage() : 'A database error occurred.', 500);
}