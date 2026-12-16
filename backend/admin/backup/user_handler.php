<?php
$debug = true;
ini_set('display_errors', $debug ? 1 : 0);
error_reporting(E_ALL);

require __DIR__ . '/require_admin.php';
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

function idsFromPost() {
    $raw = $_POST['ids'] ?? [];
    if (!is_array($raw)) $raw = [$raw];
    $ids = array_values(array_unique(array_filter(array_map('intval', $raw), function ($i) { return $i > 0; })));
    if (!$ids) fail('No users selected.');
    if (count($ids) > 500) fail('Too many users selected at once.');
    return $ids;
}

function adminIdsAmong(PDO $conn, array $ids) {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $st = $conn->prepare("SELECT user_id FROM users WHERE user_role = 'admin' AND user_id IN ($ph)");
    $st->execute($ids);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function guardAdminRemoval(PDO $conn, array $ids, $actorId, $verb) {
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

$action = $_POST['action'] ?? '';

try {
    switch ($action) {

        case 'archive_users':
        case 'restore_users':
            $ids = idsFromPost();
            $flag = $action === 'archive_users' ? 1 : 0;
            if ($flag) guardAdminRemoval($conn, $ids, $ADMIN_ID, 'archive');
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $conn->prepare("UPDATE users SET user_is_archived = ? WHERE user_id IN ($ph)");
            $stmt->execute(array_merge([$flag], $ids));
            admin_log($conn, $ADMIN_ID, 'admin:' . $action, ['ids' => $ids]);
            echo count($ids) . ($flag ? ' user(s) archived.' : ' user(s) restored.');
            break;

        case 'delete_users':
            $ids = idsFromPost();
            guardAdminRemoval($conn, $ids, $ADMIN_ID, 'delete');
            if (adminIdsAmong($conn, $ids)) {
                fail("Admin accounts can't be deleted. Archive them instead so the history is kept.", 409);
            }
            $conn->beginTransaction();
            try {
                foreach ($ids as $uid) {
                    $s = $conn->prepare("SELECT schooluser_id FROM schoolusers WHERE user_id = ?");
                    $s->execute([$uid]);
                    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $suid) {
                        foreach (['passwordresets', 'executivedirectors', 'programdirectors'] as $table) {
                            $d = $conn->prepare("DELETE FROM $table WHERE schooluser_id = ?");
                            $d->execute([$suid]);
                        }
                    }
                    $conn->prepare("DELETE FROM schoolusers WHERE user_id = ?")->execute([$uid]);
                    $conn->prepare("DELETE FROM users WHERE user_id = ?")->execute([$uid]);
                }
                $conn->commit();
            } catch (PDOException $e) {
                $conn->rollBack();
                throw $e;
            }
            admin_log($conn, $ADMIN_ID, 'admin:delete_users', ['ids' => $ids]);
            echo count($ids) . ' user(s) deleted.';
            break;

        case 'edit_user':
            $id    = (int)($_POST['user_id'] ?? 0);
            $first = trim($_POST['first_name'] ?? '');
            $last  = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            // NEW: optional Given ID (schooluser_given_id on the schoolusers row).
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

            // Given ID: validate uniqueness before we touch the DB, so we can give a
            // clear error instead of surfacing a generic 23000.
            if ($given !== null && $given !== '') {
                $chk = $conn->prepare("SELECT COUNT(*) FROM schoolusers WHERE schooluser_given_id = ? AND user_id <> ?");
                $chk->execute([$given, $id]);
                if ((int)$chk->fetchColumn() > 0) {
                    fail('That Given ID is already in use by another user.', 409);
                }
                if ($given === '') fail('Given ID cannot be empty.', 400);
            }

            $conn->beginTransaction();
            try {
                $stmt = $conn->prepare("UPDATE users SET user_first_name = ?, user_last_name = ?, user_email = ? WHERE user_id = ?");
                $stmt->execute([$first, $last, $email, $id]);

                // Persist Given ID if one was sent. Uses the first schoolusers row
                // for this user; users without a schoolusers row are untouched.
                if ($given !== null && $given !== '') {
                    $conn->prepare("UPDATE schoolusers SET schooluser_given_id = ? WHERE user_id = ?")
                         ->execute([$given, $id]);
                }
                $conn->commit();
            } catch (PDOException $e) {
                $conn->rollBack();
                throw $e;
            }

            admin_log($conn, $ADMIN_ID, 'admin:edit_user', ['user_id' => $id]);
            echo 'User updated.';
            break;

        default:
            fail('Unknown action.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        // Distinguish a duplicate given_id from a duplicate email — both are UNIQUE.
        if (stripos($e->getMessage(), 'schooluser_given_id') !== false) {
            fail('That Given ID is already in use by another user.', 409);
        }
        fail('That email is already used, or other records still depend on this user.', 409);
    }
    error_log($e->getMessage());
    fail($debug ? 'Database error: ' . $e->getMessage() : 'A database error occurred.', 500);
}