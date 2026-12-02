<?php

// Admins only; provides $conn (PDO), $ADMIN, and the mail/email helpers from the login module.
require __DIR__ . '/require_admin.php';

// Set to false in production.
$debug = true;
ini_set('display_errors', $debug ? 1 : 0);
error_reporting(E_ALL);

header('Content-Type: application/json');

$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function respond($payload, $code = 200) {
    http_response_code($code);
    echo json_encode($payload);
    exit();
}

// ---------------------------------------------------------------------
// Fetch schools
// ---------------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'load_schools') {
    try {
        $stmt = $conn->query("SELECT school_id, school_name FROM schools ORDER BY school_name ASC");
        respond($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        respond(['error' => 'Database query failed'], 500);
    }
}

// ---------------------------------------------------------------------
// Fetch programs for a school
// ---------------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'load_programs' && isset($_GET['school_id'])) {
    try {
        $stmt = $conn->prepare("SELECT program_id, program_name FROM programs WHERE school_id = ? ORDER BY program_name ASC");
        $stmt->bindValue(1, (int)$_GET['school_id'], PDO::PARAM_INT);
        $stmt->execute();
        respond($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        respond(['error' => 'Database query failed'], 500);
    }
}

// ---------------------------------------------------------------------
// Create user
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['error' => 'Invalid request.'], 405);
}

$user_first_name     = trim($_POST['user_first_name'] ?? '');
$user_last_name      = trim($_POST['user_last_name'] ?? '');
$user_email          = trim($_POST['user_email'] ?? '');
$user_role           = $_POST['user_role'] ?? '';
$schooluser_given_id = trim($_POST['schooluser_given_id'] ?? '');
$school_id           = (int)($_POST['school_id'] ?? 0);
$program_id          = (int)($_POST['program_id'] ?? 0);

// Server-side validation (the browser checks can be bypassed)
if ($user_first_name === '' || $user_last_name === '' || $schooluser_given_id === '') {
    respond(['error' => 'Please fill in all required fields.'], 400);
}
if (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
    respond(['error' => 'Please enter a valid email address.'], 400);
}
if (!in_array($user_role, ['officer', 'program', 'executive', 'admin'], true)) {
    respond(['error' => 'Invalid role.'], 400);
}
if ($user_role === 'admin') {
    // Most powerful role: needs an explicit confirmation and an email that can actually sign in.
    if (($_POST['confirm_admin'] ?? '') !== '1') {
        respond(['error' => 'Creating an admin must be confirmed.'], 400);
    }
    if (!email_domain_allowed(strtolower($user_email))) {
        respond(['error' => 'Admin emails must use ' . allowed_domains_text() . ', otherwise they cannot sign in.'], 400);
    }
}
if ($user_role === 'executive' && $school_id <= 0) {
    respond(['error' => 'Please select a school for the executive.'], 400);
}
if ($user_role === 'program' && $program_id <= 0) {
    respond(['error' => 'Please select a program for the program director.'], 400);
}

try {
    $conn->beginTransaction();

    // 1. users
    $stmt = $conn->prepare("INSERT INTO users (user_first_name, user_last_name, user_email, user_role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_first_name, $user_last_name, $user_email, $user_role]);
    $user_id = $conn->lastInsertId();

    // 2. schoolusers
    $stmt = $conn->prepare("INSERT INTO schoolusers (user_id, schooluser_given_id, schooluser_password) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $schooluser_given_id, null]);
    $schooluser_id = $conn->lastInsertId();

    // 3. role-specific table
    if ($user_role === 'executive') {
        $stmt = $conn->prepare("INSERT INTO executivedirectors (schooluser_id, school_id) VALUES (?, ?)");
        $stmt->execute([$schooluser_id, $school_id]);
    } elseif ($user_role === 'program') {
        $stmt = $conn->prepare("INSERT INTO programdirectors (schooluser_id, program_id) VALUES (?, ?)");
        $stmt->execute([$schooluser_id, $program_id]);
    }

    // 4. password reset token
    $token  = bin2hex(random_bytes(32));
    $expiry = date("Y-m-d H:i:s", strtotime("+24 hours"));
    $stmt = $conn->prepare("INSERT INTO passwordresets (schooluser_id, passreset_token, passreset_date_created, passreset_date_expiry, passreset_is_used) VALUES (?, ?, NOW(), ?, 0)");
    // Only the SHA-256 hash is stored; reset.php hashes the token from the link before looking it up.
    $stmt->execute([$schooluser_id, hash('sha256', $token), $expiry]);

    $conn->commit();
    admin_log($conn, (int) $ADMIN['user_id'], 'admin:create_user', ['user_id' => (int) $user_id, 'email' => $user_email, 'role' => $user_role]);
} catch (Throwable $e) {
    // Catches PDOException too (the old catch only caught PHPMailer's Exception).
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    if ($e instanceof PDOException && $e->getCode() === '23000') {
        respond(['error' => 'A user with that email or given ID already exists.'], 409);
    }

    error_log($e->getMessage());
    respond(['error' => $debug ? 'Failed to create user: ' . $e->getMessage() : 'Failed to create user.'], 500);
}

// ---------------------------------------------------------------------
// 5. Send email (after commit, so an email failure doesn't undo the user)
// ---------------------------------------------------------------------
$link     = app_url('reset.php', ['token' => $token]);
$safeName = e($user_first_name);
$safeLink = e($link);

$sent = send_mail(
    $user_email,
    'Create Your Password',
    "<h3>Welcome, {$safeName}</h3>"
    . "<p>Click below to set your password:</p>"
    . "<p><a href='{$safeLink}'>{$safeLink}</a></p>"
    . "<p>This link expires in 24 hours.</p>",
    "Welcome, {$user_first_name}. Set your password here: {$link}\nThis link expires in 24 hours."
);

if ($sent) {
    respond(['success' => true, 'message' => 'User created and email sent.']);
}
respond([
    'success' => true,
    'message' => 'User created, but the email could not be sent. Please resend the password link manually.'
]);
