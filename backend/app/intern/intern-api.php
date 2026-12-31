<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function formatProfilePhotoUrl(?string $photo): ?string {
    if ($photo === null) {
        return null;
    }

    $photo = trim($photo);
    if ($photo === '') {
        return null;
    }

    if (
        preg_match('#^(https?:)?//#i', $photo) ||
        str_starts_with($photo, '/') ||
        str_starts_with($photo, '../') ||
        str_starts_with($photo, 'uploads/')
    ) {
        return $photo;
    }

    return '../../../uploads/profilephotos/' . rawurlencode(basename($photo));
}

function getInternContext(PDO $pdo, int $userId): array {
    $profile = fetchFullInternProfile($pdo, $userId);

    if (is_array($profile) && array_key_exists('profile_photo', $profile)) {
        $profile['profile_photo'] = formatProfilePhotoUrl(
            $profile['profile_photo'] !== null ? (string) $profile['profile_photo'] : null
        );
    }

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

function handleUpload(string $fieldName, string $subDir, array $allowedExts, array $allowedMimes = [], ?string $fallbackField = 'file'): array {
    if (!isset($_FILES[$fieldName]) && $fallbackField !== null && isset($_FILES[$fallbackField])) {
        $fieldName = $fallbackField;
    }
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

    $targetDir = __DIR__ . '/../../../uploads/' . $subDir;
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
        'file_path' => '/uploads/' . $subDir . '/' . $safeName,
    ];
}

function requireInternshipId(?int $internshipId): int {
    if (!$internshipId) {
        jsonResponse(['error' => 'No active internship placement found for your account.'], 400);
    }
    return $internshipId;
}

function getLatestFinalReportId(PDO $pdo, int $internshipId): ?int {
    $stmt = $pdo->prepare("
        SELECT finalreport_id
        FROM finalreports
        WHERE internship_id = :iid
        ORDER BY finalreport_id DESC
        LIMIT 1
    ");
    $stmt->execute([':iid' => $internshipId]);
    $id = $stmt->fetchColumn();
    return $id !== false ? (int) $id : null;
}

try {
    $pdo = getDbConnection();
    $rawInput = file_get_contents('php://input');
    $jsonInput = json_decode($rawInput ?: '', true);
    $input = is_array($jsonInput) ? array_merge($_POST, $jsonInput) : $_POST;

    $tabId = resolveTabId($input);
    $user = requireInternUser($pdo, $tabId);

    $userId = (int) $user['user_id'];
    $action = (string) ($_GET['action'] ?? $_POST['action'] ?? $input['action'] ?? '');
    $ctx = getInternContext($pdo, $userId);
    $internshipId = $ctx['internship_id'];

    if ($action === 'dashboard') {
        $stmtNotifs = $pdo->prepare("
            SELECT
                n.notification_id AS notif_id,
                n.notif_type AS notif_subject,
                n.notif_message,
                n.notif_date_created,
                nr.notifrecip_is_read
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

        $statuses = [];
        $attendanceReports = [];
        $attendanceLogs = [];
        $accomplishmentReports = [];
        $accomplishmentLogs = [];
        $finalReport = null;
        $finalReportId = 0;
        $evaluation = [
            'grades'            => null,
            'assessment_scores' => [],
            'feedback'          => [],
        ];

        if ($internshipId) {
            $stmtStatus = $pdo->prepare("
                SELECT status_id, internship_id, status_date_created, status_text, status_remarks
                FROM statuses
                WHERE internship_id = :iid
                ORDER BY status_date_created DESC
                LIMIT 50
            ");
            $stmtStatus->execute([':iid' => $internshipId]);
            $statuses = $stmtStatus->fetchAll();

            $stmtAttRep = $pdo->prepare("
                SELECT
                    attrep_id,
                    internship_id,
                    attrep_month,
                    attrep_position,
                    attrep_filename,
                    attrep_file_path,
                    attrep_date_uploaded
                FROM attendancereports
                WHERE internship_id = :iid
                ORDER BY attrep_date_uploaded DESC, attrep_id DESC
            ");
            $stmtAttRep->execute([':iid' => $internshipId]);
            $attendanceReports = $stmtAttRep->fetchAll();

            $stmtAttLog = $pdo->prepare("
                SELECT
                    al.attlog_id,
                    al.attrep_id,
                    ar.attrep_month,
                    al.attlog_date,
                    al.attlog_time_in,
                    al.attlog_time_out
                FROM attendancelogs al
                INNER JOIN attendancereports ar ON ar.attrep_id = al.attrep_id
                WHERE ar.internship_id = :iid
                ORDER BY al.attlog_date DESC, al.attlog_id DESC
            ");
            $stmtAttLog->execute([':iid' => $internshipId]);
            $attendanceLogs = $stmtAttLog->fetchAll();

            $stmtAccRep = $pdo->prepare("
                SELECT
                    accreport_id,
                    accreport_id AS accrep_id,
                    internship_id,
                    accrep_month,
                    accrep_position,
                    accrep_filename,
                    accrep_file_path,
                    accrep_date_uploaded
                FROM accomplishmentreports
                WHERE internship_id = :iid
                ORDER BY accrep_date_uploaded DESC, accreport_id DESC
            ");
            $stmtAccRep->execute([':iid' => $internshipId]);
            $accomplishmentReports = $stmtAccRep->fetchAll();

            $stmtAccLog = $pdo->prepare("
                SELECT
                    acl.acclog_id,
                    acl.accomplishment_id AS accrep_id,
                    acr.accrep_month,
                    acl.acclog_text
                FROM accomplishmentlogs acl
                INNER JOIN accomplishmentreports acr ON acr.accreport_id = acl.accomplishment_id
                WHERE acr.internship_id = :iid
                ORDER BY acl.acclog_id DESC
            ");
            $stmtAccLog->execute([':iid' => $internshipId]);
            $accomplishmentLogs = $stmtAccLog->fetchAll();

            $stmtFinal = $pdo->prepare("
                SELECT
                    finalreport_id,
                    internship_id,
                    finalreport_specialization,
                    finalreport_filename,
                    finalreport_file_path,
                    finalreport_date_uploaded
                FROM finalreports
                WHERE internship_id = :iid
                ORDER BY finalreport_date_uploaded DESC, finalreport_id DESC
                LIMIT 1
            ");
            $stmtFinal->execute([':iid' => $internshipId]);
            $finalReport = $stmtFinal->fetch() ?: null;
            $finalReportId = $finalReport ? (int) $finalReport['finalreport_id'] : 0;

            $stmtGrades = $pdo->prepare("
                SELECT
                    supervisor_grade,
                    supervisor_date_graded,
                    io_grade,
                    io_date_graded,
                    total_grade
                FROM internshipgrades
                WHERE internship_id = :iid
                ORDER BY internshipgrade_id DESC
                LIMIT 1
            ");
            $stmtGrades->execute([':iid' => $internshipId]);
            $evaluation['grades'] = $stmtGrades->fetch() ?: null;

            $stmtScores = $pdo->prepare("
                SELECT
                    ac.ass_content_question AS assessmentcontent_text,
                    ag.assessment_grade AS assessmentgrade_score
                FROM assessmentgrades ag
                INNER JOIN assessmentcontents ac ON ac.assessment_content_id = ag.assessment_content_id
                WHERE ag.internship_id = :iid
                ORDER BY ag.assessment_content_id ASC
            ");
            $stmtScores->execute([':iid' => $internshipId]);
            $evaluation['assessment_scores'] = $stmtScores->fetchAll();

            $stmtFeedback = $pdo->prepare("
                SELECT
                    af.afeedback_question AS assessmentfeedback_question,
                    f.feedback_answer,
                    f.feedback_yesno
                FROM feedback f
                LEFT JOIN assessmentfeedback af ON af.afeedback_content_id = f.afeedback_content_id
                WHERE f.internship_id = :iid
                ORDER BY f.feedback_id ASC
            ");
            $stmtFeedback->execute([':iid' => $internshipId]);
            $evaluation['feedback'] = $stmtFeedback->fetchAll();
        }

        $stmtNarratives = $pdo->prepare("
            SELECT
                fpc.fp_id,
                fpc.fp_id AS finalpapercontent_id,
                fpc.fp_content_question,
                fpc.fp_content_question AS finalpapercontent_question,
                fn.finalnarrative_id,
                fn.finalnarrative_answer
            FROM finalpapercontents fpc
            LEFT JOIN finalnarratives fn
                ON fn.fp_id = fpc.fp_id AND fn.finalreport_id = :frid
            ORDER BY fpc.fp_id ASC
        ");
        $stmtNarratives->execute([':frid' => $finalReportId]);
        $narratives = $stmtNarratives->fetchAll();

        jsonResponse([
            'profile'                => $ctx['profile'],
            'placement'              => $ctx['placement'],
            'notifications'          => $notifications,
            'events'                 => $events,
            'narratives'             => $narratives,
            'statuses'               => $statuses,
            'attendance_reports'     => $attendanceReports,
            'attendance_logs'        => $attendanceLogs,
            'accomplishment_reports' => $accomplishmentReports,
            'accomplishment_logs'    => $accomplishmentLogs,
            'final_report'           => $finalReport,
            'evaluation'             => $evaluation,
        ]);
    }

    if ($action === 'mark_all_notifications_read') {
        $stmt = $pdo->prepare("
            UPDATE notificationrecipients
            SET notifrecip_is_read = 1
            WHERE user_id = :uid
        ");
        $stmt->execute([':uid' => $userId]);
        jsonResponse(['success' => true]);
    }

    if ($action === 'mark_notification_read') {
        $notifId = (int) ($input['notif_id'] ?? $input['notification_id'] ?? 0);
        if ($notifId <= 0) {
            jsonResponse(['error' => 'Invalid notification ID.'], 400);
        }
        $stmt = $pdo->prepare("
            UPDATE notificationrecipients
            SET notifrecip_is_read = 1
            WHERE user_id = :uid AND notification_id = :nid
        ");
        $stmt->execute([':uid' => $userId, ':nid' => $notifId]);
        jsonResponse(['success' => true]);
    }

    if ($action === 'add_status') {
        $iid = requireInternshipId($internshipId);
        $statusText = trim((string) ($input['status_text'] ?? $input['message'] ?? $input['status_message'] ?? ''));
        $statusRemarks = trim((string) ($input['status_remarks'] ?? $input['remarks'] ?? ''));
        if ($statusText === '') {
            jsonResponse(['error' => 'Status milestone cannot be empty.'], 400);
        }
        $stmt = $pdo->prepare("
            INSERT INTO statuses (internship_id, status_text, status_remarks, status_date_created)
            VALUES (:iid, :txt, :rem, NOW())
        ");
        $stmt->execute([
            ':iid' => $iid,
            ':txt' => $statusText,
            ':rem' => $statusRemarks !== '' ? $statusRemarks : null,
        ]);
        jsonResponse(['success' => true, 'id' => (int) $pdo->lastInsertId()]);
    }

    if ($action === 'upload_attendance_report') {
        $iid = requireInternshipId($internshipId);
        $upload = handleUpload(
            'report_file',
            'reports',
            ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg'],
            [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'image/png',
                'image/jpeg',
            ]
        );
        $month = trim((string) ($input['month'] ?? $input['attrep_month'] ?? $input['period'] ?? ''));
        $position = trim((string) ($input['position'] ?? $input['attrep_position'] ?? ''));
        $stmt = $pdo->prepare("
            INSERT INTO attendancereports (
                internship_id,
                attrep_month,
                attrep_position,
                attrep_filename,
                attrep_file_path,
                attrep_date_uploaded
            )
            VALUES (:iid, :month, :pos, :fname, :path, NOW())
        ");
        $stmt->execute([
            ':iid'   => $iid,
            ':month' => $month !== '' ? $month : null,
            ':pos'   => $position !== '' ? $position : null,
            ':fname' => $upload['filename'],
            ':path'  => $upload['file_path'],
        ]);
        jsonResponse([
            'success'   => true,
            'attrep_id' => (int) $pdo->lastInsertId(),
            'file_path' => $upload['file_path'],
            'filename'  => $upload['filename'],
        ]);
    }

    if ($action === 'add_attendance_log') {
        $iid = requireInternshipId($internshipId);
        $attrepId = (int) ($input['attrep_id'] ?? 0);
        $date = trim((string) ($input['attlog_date'] ?? $input['date'] ?? date('Y-m-d')));
        $timeIn = trim((string) ($input['attlog_time_in'] ?? $input['time_in'] ?? ''));
        $timeOut = trim((string) ($input['attlog_time_out'] ?? $input['time_out'] ?? ''));
        if ($attrepId <= 0) {
            jsonResponse(['error' => 'Please select an attendance report first.'], 400);
        }
        if ($date === '' || $timeIn === '' || $timeOut === '') {
            jsonResponse(['error' => 'Date, time in, and time out are required.'], 400);
        }

        $stmtOwn = $pdo->prepare("
            SELECT attrep_id FROM attendancereports
            WHERE attrep_id = :rid AND internship_id = :iid
            LIMIT 1
        ");
        $stmtOwn->execute([':rid' => $attrepId, ':iid' => $iid]);
        if (!$stmtOwn->fetchColumn()) {
            jsonResponse(['error' => 'Attendance report not found for your internship.'], 403);
        }

        $stmt = $pdo->prepare("
            INSERT INTO attendancelogs (attrep_id, attlog_date, attlog_time_in, attlog_time_out)
            VALUES (:rid, :dt, :tin, :tout)
        ");
        $stmt->execute([
            ':rid'  => $attrepId,
            ':dt'   => $date,
            ':tin'  => $timeIn,
            ':tout' => $timeOut,
        ]);
        jsonResponse(['success' => true, 'id' => (int) $pdo->lastInsertId()]);
    }

    if ($action === 'upload_accomplishment_report') {
        $iid = requireInternshipId($internshipId);
        $upload = handleUpload(
            'report_file',
            'reports',
            ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg'],
            [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'image/png',
                'image/jpeg',
            ]
        );
        $month = trim((string) ($input['month'] ?? $input['accrep_month'] ?? $input['period'] ?? ''));
        $position = trim((string) ($input['position'] ?? $input['accrep_position'] ?? ''));
        $stmt = $pdo->prepare("
            INSERT INTO accomplishmentreports (
                internship_id,
                accrep_month,
                accrep_position,
                accrep_filename,
                accrep_file_path,
                accrep_date_uploaded
            )
            VALUES (:iid, :month, :pos, :fname, :path, NOW())
        ");
        $stmt->execute([
            ':iid'   => $iid,
            ':month' => $month !== '' ? $month : null,
            ':pos'   => $position !== '' ? $position : null,
            ':fname' => $upload['filename'],
            ':path'  => $upload['file_path'],
        ]);
        jsonResponse([
            'success'      => true,
            'accreport_id' => (int) $pdo->lastInsertId(),
            'file_path'    => $upload['file_path'],
            'filename'     => $upload['filename'],
        ]);
    }

    if ($action === 'add_accomplishment_log') {
        $iid = requireInternshipId($internshipId);
        $accrepId = (int) ($input['accrep_id'] ?? $input['accomplishment_id'] ?? $input['accreport_id'] ?? 0);
        $text = trim((string) ($input['acclog_text'] ?? $input['summary'] ?? $input['description'] ?? ''));
        if ($accrepId <= 0) {
            jsonResponse(['error' => 'Please select an accomplishment report first.'], 400);
        }
        if ($text === '') {
            jsonResponse(['error' => 'Accomplishment entry text is required.'], 400);
        }

        $stmtOwn = $pdo->prepare("
            SELECT accreport_id FROM accomplishmentreports
            WHERE accreport_id = :rid AND internship_id = :iid
            LIMIT 1
        ");
        $stmtOwn->execute([':rid' => $accrepId, ':iid' => $iid]);
        if (!$stmtOwn->fetchColumn()) {
            jsonResponse(['error' => 'Accomplishment report not found for your internship.'], 403);
        }

        $stmt = $pdo->prepare("
            INSERT INTO accomplishmentlogs (accomplishment_id, acclog_text)
            VALUES (:rid, :txt)
        ");
        $stmt->execute([':rid' => $accrepId, ':txt' => $text]);
        jsonResponse(['success' => true, 'id' => (int) $pdo->lastInsertId()]);
    }

    if ($action === 'upload_final_report') {
        $iid = requireInternshipId($internshipId);
        $upload = handleUpload(
            'final_file',
            'reports',
            ['pdf', 'doc', 'docx'],
            [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ]
        );
        $specialization = trim((string) ($input['specialization'] ?? $input['finalreport_specialization'] ?? ''));
        $stmt = $pdo->prepare("
            INSERT INTO finalreports (
                internship_id,
                finalreport_specialization,
                finalreport_filename,
                finalreport_file_path,
                finalreport_date_uploaded
            )
            VALUES (:iid, :spec, :fname, :path, NOW())
        ");
        $stmt->execute([
            ':iid'   => $iid,
            ':spec'  => $specialization !== '' ? $specialization : null,
            ':fname' => $upload['filename'],
            ':path'  => $upload['file_path'],
        ]);
        jsonResponse([
            'success'        => true,
            'finalreport_id' => (int) $pdo->lastInsertId(),
            'file_path'      => $upload['file_path'],
            'filename'       => $upload['filename'],
        ]);
    }

    if ($action === 'notify_officer') {
        $subject = trim((string) ($input['subject'] ?? 'Intern Update'));
        $message = trim((string) ($input['message'] ?? ''));
        if ($message === '') {
            jsonResponse(['error' => 'Notification message cannot be empty.'], 400);
        }

        $pdo->beginTransaction();
        $stmtN = $pdo->prepare("
            INSERT INTO notifications (user_id, notif_type, notif_message, notif_date_created)
            VALUES (:sender, :type, :msg, NOW())
        ");
        $stmtN->execute([
            ':sender' => $userId,
            ':type'   => $subject,
            ':msg'    => $message,
        ]);
        $notifId = (int) $pdo->lastInsertId();

        $stmtOff = $pdo->query("
            SELECT user_id FROM users
            WHERE LOWER(user_role) = 'officer'
              AND (user_is_archived = 0 OR user_is_archived IS NULL)
        ");
        $officers = $stmtOff ? $stmtOff->fetchAll(PDO::FETCH_COLUMN) : [];

        $stmtRec = $pdo->prepare("
            INSERT INTO notificationrecipients (notification_id, user_id, notifrecip_is_read)
            VALUES (:nid, :uid, 0)
        ");
        foreach ($officers as $officerUid) {
            $stmtRec->execute([':nid' => $notifId, ':uid' => (int) $officerUid]);
        }
        $pdo->commit();

        jsonResponse(['success' => true, 'notification_id' => $notifId, 'recipients' => count($officers)]);
    }

    if ($action === 'save_narrative') {
        $iid = requireInternshipId($internshipId);
        $fpId = (int) ($input['finalpapercontent_id'] ?? $input['fp_id'] ?? 0);
        $answer = trim((string) ($input['answer'] ?? $input['finalnarrative_answer'] ?? ''));
        if ($fpId <= 0) {
            jsonResponse(['error' => 'Invalid narrative question ID.'], 400);
        }

        $finalReportId = getLatestFinalReportId($pdo, $iid);
        if (!$finalReportId) {
            jsonResponse(['error' => 'Please upload your final report before saving narrative responses.'], 400);
        }

        $stmtCheck = $pdo->prepare("
            SELECT finalnarrative_id FROM finalnarratives
            WHERE finalreport_id = :frid AND fp_id = :fpid
            LIMIT 1
        ");
        $stmtCheck->execute([':frid' => $finalReportId, ':fpid' => $fpId]);
        $existingId = $stmtCheck->fetchColumn();

        if ($existingId) {
            $stmtUpd = $pdo->prepare("
                UPDATE finalnarratives
                SET finalnarrative_answer = :ans
                WHERE finalnarrative_id = :id
            ");
            $stmtUpd->execute([':ans' => $answer, ':id' => (int) $existingId]);
        } else {
            $stmtIns = $pdo->prepare("
                INSERT INTO finalnarratives (finalreport_id, fp_id, finalnarrative_answer)
                VALUES (:frid, :fpid, :ans)
            ");
            $stmtIns->execute([':frid' => $finalReportId, ':fpid' => $fpId, ':ans' => $answer]);
        }

        jsonResponse(['success' => true]);
    }

    jsonResponse(['error' => 'Unknown action: ' . $action], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['error' => $e->getMessage()], 500);
}
