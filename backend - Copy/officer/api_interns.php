<?php
header('Content-Type: application/json');
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require '../../utilities/PHPMailer/PHPMailer.php';
require '../../utilities/PHPMailer/SMTP.php';
require '../../utilities/PHPMailer/Exception.php';
use PHPMailer\PHPMailer\PHPMailer;
// Aliased so it doesn't shadow PHP's own Exception / PDOException handling.
use PHPMailer\PHPMailer\Exception as MailException;

require '../../utilities/database/database.php';

// ---------------------------------------------------------------------------
// Deployment config
// ---------------------------------------------------------------------------
// Base URL where the password-reset page (reset.php) is served, no trailing
// slash. Override by defining APP_RESET_BASE_URL before this file is included,
// or move this into a shared config / bootstrap.
if (!defined('APP_RESET_BASE_URL')) {
    define('APP_RESET_BASE_URL', 'http://localhost/backend/login');
}

/**
 * Build the link that the intern will click in the email.
 * reset.php reads ?token=<raw-token> and hashes it server-side.
 */
function build_reset_link(string $token): string {
    return rtrim(APP_RESET_BASE_URL, '/') . '/reset.php?' . http_build_query(['token' => $token]);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET: Fetch Intern Masterlist
if ($method === 'GET') {
    $sql = "
    SELECT 
        i.intern_id,
        u.user_first_name AS first_name,
        u.user_last_name AS last_name,
        CONCAT(u.user_first_name, ' ', u.user_last_name) AS full_name,
        su.schooluser_given_id,
        p.program_id,
        p.program_name,
        s.school_id,
        s.school_name,
        u.user_email AS email,
        i.intern_birthdate AS birthdate,
        i.intern_gender AS gender,
        i.intern_city AS city,
        i.intern_province_or_state AS province_or_state,
        i.intern_postal_code AS postal_code,
        i.intern_country AS country,
        su.schooluser_password
    FROM interns i
    JOIN schoolusers su ON i.schooluser_id = su.schooluser_id
    JOIN users u ON su.user_id = u.user_id
    JOIN programs p ON i.program_id = p.program_id
    JOIN schools s ON p.school_id = s.school_id
    ";

    $stmt = $conn->query($sql);
    $interns = [];

    while ($row = $stmt->fetch()) {
        if (is_null($row['schooluser_password'])) {
            $status = 'Pending';
        } elseif (empty($row['full_name']) || empty($row['schooluser_given_id']) || empty($row['program_name']) || empty($row['school_name']) || empty($row['email']) || empty($row['birthdate']) || empty($row['gender']) || empty($row['city']) || empty($row['province_or_state']) || empty($row['postal_code']) || empty($row['country'])) {
            $status = 'Incomplete';
        } else {
            $status = 'OK';
        }

        $interns[] = [
            'intern_id' => $row['intern_id'],
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'full_name' => $row['full_name'],
            'schooluser_given_id' => $row['schooluser_given_id'],
            'program_name' => $row['program_name'],
            'school_name' => $row['school_name'],
            'email' => $row['email'],
            'birthdate' => $row['birthdate'],
            'gender' => $row['gender'],
            'city' => $row['city'],
            'province_or_state' => $row['province_or_state'],
            'postal_code' => $row['postal_code'],
            'country' => $row['country'],
            'account_status' => $status,
            'school_id' => $row['school_id'],
            'program_id' => $row['program_id'],
        ];
    }
    echo json_encode($interns);
    exit;
}

// POST Handling
$inputData = json_decode(file_get_contents("php://input"), true);

if ($action === 'add') {
    if (!isset($inputData["interns"]) || !is_array($inputData["interns"])) {
        echo json_encode(["success" => false, "message" => "Invalid payload"]);
        exit;
    }

    try {
        $conn->beginTransaction();
        $errors = [];
        $successCount = 0;

        $rowNum = 0;
        foreach ($inputData["interns"] as $i => $row) {
            $first = $row["firstName"];
            $last = $row["lastName"];
            $email = $row["email"];
            $schoolUserGivenId = $row["schoolUserId"];
            $schoolName = $row["schoolName"];
            $programName = $row["programName"];
            $birthdate = $row["birthdate"];
            $gender = $row["gender"];
            $city = $row["city"];
            $province = $row["province"];
            $postal = $row["postal"];
            $country = $row["country"];

            // ---- Program / school validation (no writes yet) ----
            $stmt = $conn->prepare("
                SELECT p.program_id, s.school_id, s.school_name
                FROM programs p
                INNER JOIN schools s ON p.school_id = s.school_id
                WHERE p.program_name = :program_name LIMIT 1
            ");
            $stmt->execute(["program_name" => $programName]);
            $programData = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$programData) {
                $errors[] = ["row" => $i, "message" => "Invalid program name", "field" => "program_name"];
                continue;
            }
            if ($programData["school_name"] !== $schoolName) {
                $errors[] = ["row" => $i, "message" => "School does not match program", "field" => "school_name"];
                continue;
            }
            $programId = $programData["program_id"];

            // ---- Per-row savepoint: all-or-nothing for this intern ----
            // The savepoint name uses a numeric counter (not the array key)
            // so associative keys can't collide.
            $savepoint = "row_" . $rowNum;
            $rowNum++;
            $conn->exec("SAVEPOINT $savepoint");

            try {
                // 1) users
                $stmt = $conn->prepare("INSERT INTO users (user_first_name, user_last_name, user_email, user_role, user_is_archived) VALUES (:first, :last, :email, 'intern', 0)");
                $stmt->execute(["first" => $first, "last" => $last, "email" => $email]);
                $userId = $conn->lastInsertId();

                // 2) schoolusers
                $stmt = $conn->prepare("INSERT INTO schoolusers (user_id, schooluser_given_id, schooluser_password) VALUES (:user_id, :given_id, NULL)");
                $stmt->execute(["user_id" => $userId, "given_id" => $schoolUserGivenId]);
                $schoolUserId = $conn->lastInsertId();

                // 3) password reset token — store SHA-256 HASH, not the raw token.
                //    reset.php hashes the token from the URL and compares against
                //    passreset_token, so a raw token here would never match.
                $token  = bin2hex(random_bytes(32));
                $expiry = date("Y-m-d H:i:s", strtotime("+24 hours"));
                $stmt = $conn->prepare("INSERT INTO passwordresets (schooluser_id, passreset_token, passreset_date_created, passreset_date_expiry, passreset_is_used) VALUES (?, ?, NOW(), ?, 0)");
                $stmt->execute([$schoolUserId, hash('sha256', $token), $expiry]);

                // 4) send the email. If this fails we roll the whole row back
                //    so the officer can retry without leaving orphaned accounts.
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = '127.0.0.1';
                $mail->SMTPAuth = false;
                $mail->Port = 1025;
                $mail->setFrom('no-reply@school.local', 'School System');
                $mail->addAddress($email, $first);

                $link     = build_reset_link($token);
                $safeName = htmlspecialchars((string) $first, ENT_QUOTES, 'UTF-8');
                $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');

                $mail->isHTML(true);
                $mail->Subject = "Create Your Password";
                $mail->Body = "<h3>Welcome, {$safeName}</h3>"
                            . "<p>Please click the link below to set your password:</p>"
                            . "<p><a href='{$safeLink}'>{$safeLink}</a></p>"
                            . "<p>This link will expire in 24 hours.</p>";
                $mail->AltBody = "Welcome, {$first}. Set your password here: {$link}\nThis link expires in 24 hours.";
                $mail->send();

                // 5) interns
                $stmt = $conn->prepare("INSERT INTO interns (schooluser_id, program_id, intern_birthdate, intern_gender, intern_city, intern_province_or_state, intern_postal_code, intern_country) VALUES (:schooluser_id, :program_id, :birthdate, :gender, :city, :province, :postal, :country)");
                $stmt->execute([
                    "schooluser_id" => $schoolUserId, "program_id" => $programId,
                    "birthdate" => $birthdate ?: null, "gender" => $gender ?: null,
                    "city" => $city ?: null, "province" => $province ?: null,
                    "postal" => $postal ?: null, "country" => $country ?: null
                ]);

                $conn->exec("RELEASE SAVEPOINT $savepoint");
                $successCount++;

            } catch (MailException $e) {
                // SMTP / PHPMailer failure — roll this row back, let the officer retry.
                $conn->exec("ROLLBACK TO SAVEPOINT $savepoint");
                $conn->exec("RELEASE SAVEPOINT $savepoint");
                $errors[] = [
                    "row" => $i,
                    "message" => "Could not send the password email: " . $e->getMessage(),
                    "field" => "email",
                ];
            } catch (Throwable $e) {
                // Any other per-row failure (e.g. duplicate email / given id).
                $conn->exec("ROLLBACK TO SAVEPOINT $savepoint");
                $conn->exec("RELEASE SAVEPOINT $savepoint");

                $msg = $e->getMessage();
                if (str_contains($msg, "users.user_email")) {
                    $errors[] = ["row" => $i, "message" => "Email already exists", "field" => "email"];
                } elseif (str_contains($msg, "schooluser_given_id")) {
                    $errors[] = ["row" => $i, "message" => "School User ID already exists", "field" => "school_user_id"];
                } else {
                    error_log("[api_interns add] row {$i}: " . $msg);
                    $errors[] = ["row" => $i, "message" => "Database error occurred", "field" => "database"];
                }
            }
        }

        $conn->commit();
        echo json_encode(["success" => count($errors) === 0, "inserted" => $successCount, "errors" => $errors]);
    } catch (Throwable $inner) {
        if ($conn->inTransaction()) $conn->rollBack();
        error_log("[api_interns add] batch failed: " . $inner->getMessage());
        echo json_encode(["success" => false, "errors" => [[
            "row" => 0,
            "message" => "Database error occurred",
            "field" => "database",
        ]]]);
    }
    exit;
}

if ($action === 'update') {
    if (!$inputData) {
        echo json_encode(["success" => false, "message" => "Invalid input"]);
        exit;
    }
    try {
        $conn->beginTransaction();
        $stmt = $conn->prepare("SELECT i.schooluser_id, u.user_id, i.program_id FROM interns i JOIN schoolusers su ON su.schooluser_id = i.schooluser_id JOIN users u ON u.user_id = su.user_id WHERE i.intern_id = ?");
        $stmt->execute([$inputData['intern_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new Exception("Intern not found");

        $user_id = $row['user_id'];
        $schooluser_id = $row['schooluser_id'];

        $stmt = $conn->prepare("UPDATE users SET user_first_name = ?, user_last_name = ?, user_email = ?, user_date_updated = NOW() WHERE user_id = ?");
        $stmt->execute([$inputData['first_name'], $inputData['last_name'], $inputData['email'], $user_id]);

        $stmt = $conn->prepare("UPDATE schoolusers SET schooluser_given_id = ? WHERE schooluser_id = ?");
        $stmt->execute([$inputData['schooluser_given_id'], $schooluser_id]);

        $stmt = $conn->prepare("SELECT program_id FROM programs WHERE program_id = ?");
        $stmt->execute([$inputData['program_id']]);
        $program = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$program) throw new Exception("Program not found");

        $stmt = $conn->prepare("UPDATE interns SET program_id = ?, intern_birthdate = ?, intern_gender = ?, intern_city = ?, intern_province_or_state = ?, intern_postal_code = ?, intern_country = ? WHERE intern_id = ?");
        $stmt->execute([
            $program['program_id'], $inputData['birthdate'], $inputData['gender'],
            $inputData['city'], $inputData['province_or_state'], $inputData['postal_code'],
            $inputData['country'], $inputData['intern_id']
        ]);

        $conn->commit();
        echo json_encode(["success" => true]);
    } catch (Throwable $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        echo json_encode(["success" => false, "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete') {
    if (!isset($inputData['intern_ids']) || !is_array($inputData['intern_ids'])) {
        echo json_encode(["success" => false, "message" => "Invalid payload: intern_ids must be an array"]);
        exit;
    }

    $ids = array_values(array_unique(array_filter(
        array_map('intval', $inputData['intern_ids']),
        fn($i) => $i > 0
    )));

    if (!$ids) {
        echo json_encode(["success" => false, "message" => "No interns selected"]);
        exit;
    }
    if (count($ids) > 500) {
        echo json_encode(["success" => false, "message" => "Too many interns selected at once"]);
        exit;
    }

    try {
        $ph = implode(',', array_fill(0, count($ids), '?'));

        // Preserve internship history: block deletion if any selected intern
        // has actual internship records. Profile-only rows in `interns` are
        // fine to cascade-delete along with the user.
        $st = $conn->prepare("SELECT COUNT(*) FROM internships WHERE intern_id IN ($ph)");
        $st->execute($ids);
        if ((int) $st->fetchColumn() > 0) {
            echo json_encode([
                "success" => false,
                "message" => "One or more selected interns have internship records and cannot be deleted. Archive them instead so the history is kept.",
            ]);
            exit;
        }

        // Fetch related rows and profile photos before deleting anything.
        $stmt = $conn->prepare(
            "SELECT i.intern_id, i.schooluser_id, su.user_id, su.profile_photo
             FROM interns i
             JOIN schoolusers su ON su.schooluser_id = i.schooluser_id
             WHERE i.intern_id IN ($ph)"
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) {
            echo json_encode(["success" => false, "message" => "No matching interns found"]);
            exit;
        }

        $uploadDir = __DIR__ . '/../../../uploads/profilephotos/';
        $picFiles  = array_filter(array_column($rows, 'profile_photo'));

        $conn->beginTransaction();
        try {
            foreach ($rows as $r) {
                $suid = $r['schooluser_id'];

                // Interns can't be executive/program directors, so only the
                // relevant child tables need cleanup here.
                foreach (['passwordresets', 'onetimepasswords'] as $table) {
                    $conn->prepare("DELETE FROM $table WHERE schooluser_id = ?")->execute([$suid]);
                }

                $conn->prepare("DELETE FROM interns WHERE intern_id = ?")->execute([$r['intern_id']]);
                $conn->prepare("DELETE FROM schoolusers WHERE schooluser_id = ?")->execute([$suid]);
                $conn->prepare("DELETE FROM users WHERE user_id = ?")->execute([$r['user_id']]);
            }
            $conn->commit();
        } catch (Throwable $e) {
            if ($conn->inTransaction()) $conn->rollBack();
            throw $e;
        }

        // Delete profile picture files only after a successful commit.
        foreach ($picFiles as $pf) {
            @unlink(rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $pf);
        }

        echo json_encode(["success" => true, "deleted" => count($rows)]);
    } catch (Throwable $e) {
        error_log("[api_interns delete] " . $e->getMessage());
        echo json_encode(["success" => false, "message" => "Database error occurred"]);
    }
    exit;
}