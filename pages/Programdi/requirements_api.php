<?php
require_once __DIR__ . '/auth.php';
$userId = requireProgramDirector(true);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../../utilities/database/database.php';
require_once __DIR__ . '/../officer/internship_requirement_helpers.php';
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function pdRequirementsRespond($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function pdRequirementsNormalizeStatus($status, $hasInternship, $startDate, $endDate, DateTimeImmutable $today)
{
    $status = trim((string)$status);
    $startDate = internshipRequirementParseDate($startDate);
    if ($status === '') {
        if (!$hasInternship) {
            return 'Not started';
        }
        $endedAt = internshipRequirementParseDate($endDate);
        if ($endedAt !== null && $endedAt <= $today) {
            return 'Completed';
        }
        return $startDate === null ? 'Start date missing' : 'Ongoing';
    }

    $normalized = strtolower($status);
    if (in_array($normalized, ['active', 'deployed', 'in progress', 'ongoing'], true)) {
        return $startDate === null ? 'Start date missing' : 'Ongoing';
    }
    if (in_array($normalized, ['complete', 'completed'], true)) {
        return 'Completed';
    }
    if (in_array($normalized, ['failed', 'withdrawn'], true)) {
        return ucfirst($normalized);
    }
    return $status;
}

function pdRequirementsFetchRows(PDO $db, $sql, array $internshipIds)
{
    if (!$internshipIds) {
        return [];
    }

    $sql .= implode(', ', array_fill(0, count($internshipIds), '?')) . ')';
    $stmt = $db->prepare($sql);
    $stmt->execute($internshipIds);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

try {
    $roleStmt = $conn->prepare("
        SELECT user_role
        FROM users
        WHERE user_id = ? AND COALESCE(user_is_archived, 0) = 0
        LIMIT 1
    ");
    $roleStmt->execute([$userId]);
    $databaseRole = strtolower(trim((string)$roleStmt->fetchColumn()));
} catch (PDOException $error) {
    error_log('PD requirements_api role check error: ' . $error->getMessage());
    pdRequirementsRespond(['success' => false, 'message' => 'Your program director account could not be verified.'], 500);
}
if (!in_array($databaseRole, ['program', 'program director'], true)) {
    pdRequirementsRespond(['success' => false, 'message' => 'This account is not an active program director.'], 403);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $providedToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $sessionToken = (string)($_SESSION['csrf'] ?? '');
    if ($sessionToken === '' || !hash_equals($sessionToken, $providedToken)) {
        pdRequirementsRespond(['success' => false, 'message' => 'Your session token is invalid. Refresh the page and try again.'], 403);
    }

    $request = json_decode(file_get_contents('php://input'), true);
    if (!is_array($request)) {
        pdRequirementsRespond(['success' => false, 'message' => 'A valid student is required.'], 400);
    }
    $recipientId = filter_var($request['user_id'] ?? null, FILTER_VALIDATE_INT);
    if ($recipientId === false || $recipientId <= 0) {
        pdRequirementsRespond(['success' => false, 'message' => 'A valid student is required.'], 400);
    }

    try {
        $recipientStmt = $conn->prepare("
            SELECT student.user_id
            FROM users student
            JOIN schoolusers student_su ON student_su.user_id = student.user_id
            JOIN interns intern ON intern.schooluser_id = student_su.schooluser_id
            WHERE student.user_id = ?
              AND student.user_role = 'intern'
              AND COALESCE(student.user_is_archived, 0) = 0
              AND EXISTS (
                  SELECT 1
                  FROM programdirectors pd
                  JOIN schoolusers pd_su ON pd_su.schooluser_id = pd.schooluser_id
                  WHERE pd.program_id = intern.program_id
                    AND pd_su.user_id = ?
              )
            LIMIT 1
        ");
        $recipientStmt->execute([$recipientId, $userId]);
        if (!$recipientStmt->fetchColumn()) {
            pdRequirementsRespond(['success' => false, 'message' => 'The student is not assigned to one of your programs.'], 404);
        }

        $conn->beginTransaction();
        $notificationStmt = $conn->prepare("
            INSERT INTO notifications (user_id, notif_type, notif_message)
            VALUES (?, ?, ?)
        ");
        $notificationStmt->execute([
            $userId,
            'Requirement Reminder',
            'Please review your Internship Requirements Checklist and submit any outstanding monthly attendance, monthly accomplishment, or final report/narrative items that are due.',
        ]);
        $notificationId = (int)$conn->lastInsertId();

        $recipientInsert = $conn->prepare("
            INSERT INTO notificationrecipients (notification_id, user_id)
            VALUES (?, ?)
        ");
        $recipientInsert->execute([$notificationId, $recipientId]);
        $conn->commit();

        pdRequirementsRespond(['success' => true, 'message' => 'Reminder sent.']);
    } catch (PDOException $error) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('PD requirements_api notification error: ' . $error->getMessage());
        pdRequirementsRespond(['success' => false, 'message' => 'The reminder could not be sent.'], 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    pdRequirementsRespond(['success' => false, 'message' => 'Only GET and POST requests are supported.'], 405);
}

try {
    $programStmt = $conn->prepare("
        SELECT DISTINCT p.program_id, p.program_name
        FROM programdirectors pd
        JOIN schoolusers pd_su ON pd_su.schooluser_id = pd.schooluser_id
        JOIN programs p ON p.program_id = pd.program_id
        WHERE pd_su.user_id = ?
        ORDER BY p.program_name
    ");
    $programStmt->execute([$userId]);
    $programs = array_map(static function ($program) {
        return [
            'program_id' => (int)$program['program_id'],
            'program_name' => (string)$program['program_name'],
        ];
    }, $programStmt->fetchAll(PDO::FETCH_ASSOC));

    $studentsStmt = $conn->prepare("
        SELECT
            student.user_id,
            student.user_first_name AS first_name,
            student.user_last_name AS last_name,
            student_su.schooluser_given_id AS student_id,
            prg.program_name,
            ip.internship_id,
            ip.internship_year,
            ip.internship_date_started,
            ip.internship_date_ended,
            latest_status.status_text
        FROM users student
        JOIN schoolusers student_su ON student_su.user_id = student.user_id
        JOIN interns intern ON intern.schooluser_id = student_su.schooluser_id
        LEFT JOIN programs prg ON prg.program_id = intern.program_id
        LEFT JOIN internships ip ON ip.internship_id = (
            SELECT latest.internship_id
            FROM internships latest
            WHERE latest.intern_id = intern.intern_id
            ORDER BY COALESCE(latest.internship_year, 0) DESC,
                     latest.internship_date_started DESC,
                     latest.internship_id DESC
            LIMIT 1
        )
        LEFT JOIN statuses latest_status ON latest_status.status_id = (
            SELECT st.status_id
            FROM statuses st
            WHERE st.internship_id = ip.internship_id
            ORDER BY st.status_date_created DESC, st.status_id DESC
            LIMIT 1
        )
        WHERE student.user_role = 'intern'
          AND COALESCE(student.user_is_archived, 0) = 0
          AND EXISTS (
              SELECT 1
              FROM programdirectors pd
              JOIN schoolusers pd_su ON pd_su.schooluser_id = pd.schooluser_id
              WHERE pd.program_id = intern.program_id
                AND pd_su.user_id = ?
          )
        ORDER BY prg.program_name, student.user_last_name, student.user_first_name, student_su.schooluser_given_id
    ");
    $studentsStmt->execute([$userId]);
    $rows = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);

    $internshipIds = [];
    foreach ($rows as $row) {
        if ($row['internship_id'] !== null) {
            $internshipIds[(int)$row['internship_id']] = true;
        }
    }
    $internshipIds = array_keys($internshipIds);

    $attendanceMonths = [];
    $attendanceRows = pdRequirementsFetchRows(
        $conn,
        'SELECT internship_id, attrep_month FROM attendancereports WHERE internship_id IN (',
        $internshipIds
    );
    foreach ($attendanceRows as $report) {
        $attendanceMonths[(int)$report['internship_id']][] = $report['attrep_month'];
    }

    $accomplishmentMonths = [];
    $accomplishmentRows = pdRequirementsFetchRows(
        $conn,
        'SELECT internship_id, accrep_month FROM accomplishmentreports WHERE internship_id IN (',
        $internshipIds
    );
    foreach ($accomplishmentRows as $report) {
        $accomplishmentMonths[(int)$report['internship_id']][] = $report['accrep_month'];
    }

    $finalSubmissions = [];
    $finalRows = pdRequirementsFetchRows(
        $conn,
        "
        SELECT
            report.internship_id,
            MAX(CASE WHEN
                NULLIF(TRIM(report.finalreport_file_path), '') IS NOT NULL
                OR NULLIF(TRIM(report.finalreport_filename), '') IS NOT NULL
                OR report.finalreport_date_uploaded IS NOT NULL
                THEN 1 ELSE 0 END
            ) AS report_submitted,
            MAX(CASE WHEN NULLIF(TRIM(narrative.finalnarrative_answer), '') IS NOT NULL
                THEN 1 ELSE 0 END
            ) AS narrative_submitted
        FROM finalreports report
        LEFT JOIN finalnarratives narrative ON narrative.finalreport_id = report.finalreport_id
        WHERE report.internship_id IN (",
        $internshipIds
    );
    foreach ($finalRows as $submission) {
        $finalSubmissions[(int)$submission['internship_id']] = [
            'report_submitted' => (bool)$submission['report_submitted'],
            'narrative_submitted' => (bool)$submission['narrative_submitted'],
        ];
    }

    $today = new DateTimeImmutable('today');
    $students = [];
    $summary = [
        'student_count' => count($rows),
        'attendance_submitted' => 0,
        'attendance_due' => 0,
        'accomplishment_submitted' => 0,
        'accomplishment_due' => 0,
        'final_submitted' => 0,
        'final_due' => 0,
        'status_counts' => [
            'ongoing' => 0,
            'completed' => 0,
            'failed' => 0,
            'withdrawn' => 0,
            'not_started' => 0,
            'start_date_missing' => 0,
            'other' => 0,
        ],
    ];

    foreach ($rows as $row) {
        $internshipId = $row['internship_id'] === null ? 0 : (int)$row['internship_id'];
        $final = $finalSubmissions[$internshipId] ?? [
            'report_submitted' => false,
            'narrative_submitted' => false,
        ];
        $finalComplete = $final['report_submitted'] && $final['narrative_submitted'];
        $progress = internshipRequirementProgress(
            $row['internship_date_started'],
            $row['internship_date_ended'],
            $attendanceMonths[$internshipId] ?? [],
            $accomplishmentMonths[$internshipId] ?? [],
            $finalComplete,
            $today
        );
        $status = pdRequirementsNormalizeStatus(
            $row['status_text'],
            $internshipId > 0,
            $row['internship_date_started'],
            $row['internship_date_ended'],
            $today
        );
        $statusKey = strtolower($status);
        if ($statusKey === 'ongoing') {
            $summary['status_counts']['ongoing']++;
        } elseif ($statusKey === 'completed') {
            $summary['status_counts']['completed']++;
        } elseif ($statusKey === 'failed') {
            $summary['status_counts']['failed']++;
        } elseif ($statusKey === 'withdrawn') {
            $summary['status_counts']['withdrawn']++;
        } elseif ($statusKey === 'not started') {
            $summary['status_counts']['not_started']++;
        } elseif ($statusKey === 'start date missing') {
            $summary['status_counts']['start_date_missing']++;
        } else {
            $summary['status_counts']['other']++;
        }

        $summary['attendance_submitted'] += $progress['attendance_submitted'];
        $summary['attendance_due'] += $progress['attendance_due'];
        $summary['accomplishment_submitted'] += $progress['accomplishment_submitted'];
        $summary['accomplishment_due'] += $progress['accomplishment_due'];
        $summary['final_submitted'] += $progress['final_submitted'];
        $summary['final_due'] += $progress['final_due'];

        $students[] = [
            'user_id' => (int)$row['user_id'],
            'student_id' => (string)($row['student_id'] ?? ''),
            'first_name' => (string)($row['first_name'] ?? ''),
            'last_name' => (string)($row['last_name'] ?? ''),
            'program_name' => (string)($row['program_name'] ?? ''),
            'internship_year' => $row['internship_year'] === null ? null : (int)$row['internship_year'],
            'internship_id' => $internshipId > 0 ? $internshipId : null,
            'internship_start_date_missing' => $internshipId > 0
                && internshipRequirementParseDate($row['internship_date_started']) === null,
            'internship_status' => $status,
            'attendance_submitted' => $progress['attendance_submitted'],
            'attendance_due' => $progress['attendance_due'],
            'accomplishment_submitted' => $progress['accomplishment_submitted'],
            'accomplishment_due' => $progress['accomplishment_due'],
            'final_report_submitted' => $final['report_submitted'],
            'final_narrative_submitted' => $final['narrative_submitted'],
            'final_complete' => $finalComplete,
            'final_due' => $progress['final_due'] > 0,
            'requirements_submitted' => $progress['requirements_submitted'],
            'requirements_due' => $progress['requirements_due'],
        ];
    }

    pdRequirementsRespond([
        'success' => true,
        'programs' => $programs,
        'summary' => $summary,
        'students' => $students,
    ]);
} catch (PDOException $error) {
    error_log('PD requirements_api database error: ' . $error->getMessage());
    pdRequirementsRespond(['success' => false, 'message' => 'Student requirements could not be loaded.'], 500);
}
