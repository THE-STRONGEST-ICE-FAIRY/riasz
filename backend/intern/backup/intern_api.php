<?php
declare(strict_types=1);

require_once __DIR__ . '/getusertab.php';

function getInternContext(PDO $pdo, int $userId): array {
    $profile = fetchFullInternProfile($pdo, $userId);

    $placement = null;
    if (!empty($profile['schooluser_id'])) {
        $stmtPlace = $pdo->prepare("
            SELECT
                it.*,
                it.internship_date_started AS internship_start_date,
                it.internship_date_ended AS internship_end_date,
                c.company_name,
                d.department_name,
                CONCAT_WS(' ', sup_u.user_first_name, sup_u.user_last_name) AS supervisor_name,
                sup_u.user_email AS supervisor_email
            FROM internships it
            INNER JOIN interns i ON i.intern_id = it.intern_id
            LEFT JOIN supervisors sup ON sup.supervisor_id = it.supervisor_id
            LEFT JOIN departments d ON d.department_id = sup.department_id
            LEFT JOIN companies c ON c.company_id = d.company_id
            LEFT JOIN users sup_u ON sup_u.user_id = sup.user_id
            WHERE i.schooluser_id = :suid
            ORDER BY it.internship_id DESC
            LIMIT 1
        ");
        $stmtPlace->execute([':suid' => (int) $profile['schooluser_id']]);
        $placement = $stmtPlace->fetch() ?: null;
    }

    return [
        'profile'       => $profile,
        'placement'     => $placement,
        'internship_id' => $placement ? (int) $placement['internship_id'] : null,
        'intern_id'     => !empty($profile['intern_id']) ? (int) $profile['intern_id'] : null,
    ];
}

function handleUpload(string $fieldName, string $subDir, array $allowedExts, array $allowedMimes = []): array {
    if (!isset($_FILES[$fieldName]) || (int) $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Please choose a valid file to upload.');
    }

    $file = $_FILES[$fieldName];
    if ((int) $file['size'] > 15 * 1024 * 1024) {
        throw new RuntimeException('File exceeds the 15MB upload limit.');
    }

    $origName = basename((string) $file['name']);
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        throw new RuntimeException('Unsupported file type. Allowed: ' . implode(', ', $allowedExts));
    }

    if (!empty($allowedMimes)) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file((string) $file['tmp_name']) ?: '';
        if (!in_array($mime, $allowedMimes, true)) {
            throw new RuntimeException('File content does not match an allowed format.');
        }
    }

    $targetDir = __DIR__ . '/uploads/' . $subDir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Failed to create upload directory.');
    }

    $safeName = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $targetDir . '/' . $safeName;
    if (!move_uploaded_file((string) $file['tmp_name'], $destPath)) {
        throw new RuntimeException('Failed to save uploaded file.');
    }

    return [
        'filename'  => $origName,
        'file_path' => 'uploads/' . $subDir . '/' . $safeName,
    ];
}

try {
    $pdo = getDbConnection();
    $rawInput = file_get_contents('php://input');
    $jsonInput = json_decode($rawInput ?: '', true);
    $input = is_array($jsonInput) ? array_merge($_POST, $jsonInput) : $_POST;

    $tabId = resolveTabId($input);
    $user = getUserFromTab($pdo, $tabId);
    if (!$user) {
        jsonResponse(['error' => 'Unauthorized session. Please log in again.'], 401);
    }

    $userId = (int) $user['user_id'];
    $action = (string) ($_GET['action'] ?? $_POST['action'] ?? $input['action'] ?? '');
    $ctx = getInternContext($pdo, $userId);
    $internshipId = $ctx['internship_id'];

    if ($action === 'dashboard') {
        $stmtNotifs = $pdo->prepare("
            SELECT n.notification_id AS notif_id, n.notif_type AS notif_subject, n.notif_message, n.notif_date_created, nr.notifrecip_is_read
            FROM notificationrecipients nr
            INNER JOIN notifications n ON n.notification_id = nr.notification_id
            WHERE nr.user_id = :uid
            ORDER BY n.notif_date_created DESC
            LIMIT 25
        ");
        $stmtNotifs->execute([':uid' => $userId]);
        $notifications = $stmtNotifs->fetchAll();

        $stmtEvents = $pdo->prepare("
            SELECT e.event_id, e.event_title, e.event_description, e.event_date
            FROM eventrecipients er
            INNER JOIN events e ON e.event_id = er.event_id
            WHERE er.user_id = :uid
            ORDER BY e.event_date ASC
            LIMIT 20
        ");
        $stmtEvents->execute([':uid' => $userId]);
        $events = $stmtEvents->fetchAll();

        $stmtNarratives = $pdo->prepare("
            SELECT
                fpc.fp_id,
                fpc.fp_content_question,
                fn.finalnarrative_id,
                fn.finalnarrative_answer