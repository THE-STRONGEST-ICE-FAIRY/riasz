<?php
require_once __DIR__ . '/auth.php';
$userId = requireExecutiveDirector(true);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../../utilities/database/database.php';
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function exdDashboardRespond($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    exdDashboardRespond(['status' => 'error', 'message' => 'Only GET requests are supported.'], 405);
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
    if (!in_array($databaseRole, ['executive', 'executive director'], true)) {
        exdDashboardRespond(['status' => 'error', 'message' => 'This account is not an active executive director.'], 403);
    }

    $scopeStmt = $conn->prepare("
        SELECT DISTINCT ed.school_id, school.school_name
        FROM executivedirectors ed
        JOIN schoolusers su ON su.schooluser_id = ed.schooluser_id
        LEFT JOIN schools school ON school.school_id = ed.school_id
        WHERE su.user_id = ? AND ed.school_id IS NOT NULL
        ORDER BY school.school_name
    ");
    $scopeStmt->execute([$userId]);
    $scopeRows = $scopeStmt->fetchAll(PDO::FETCH_ASSOC);
    $schoolIds = [];
    $schoolNames = [];
    foreach ($scopeRows as $scopeRow) {
        $schoolId = (int)$scopeRow['school_id'];
        if ($schoolId > 0 && !in_array($schoolId, $schoolIds, true)) {
            $schoolIds[] = $schoolId;
        }
        $schoolName = trim((string)($scopeRow['school_name'] ?? ''));
        if ($schoolName !== '' && !in_array($schoolName, $schoolNames, true)) {
            $schoolNames[] = $schoolName;
        }
    }
    if (!$schoolIds) {
        exdDashboardRespond([
            'status' => 'error',
            'message' => 'No school is assigned to this executive director account. Contact the Internship Officer.',
        ], 403);
    }

    $profileStmt = $conn->prepare("
        SELECT u.user_first_name, u.user_last_name, u.user_email, su.profile_photo
        FROM users u
        LEFT JOIN schoolusers su ON su.user_id = u.user_id
        WHERE u.user_id = ?
        LIMIT 1
    ");
    $profileStmt->execute([$userId]);
    $profile = $profileStmt->fetch(PDO::FETCH_ASSOC);
    if (!$profile) {
        exdDashboardRespond(['status' => 'error', 'message' => 'Executive director profile could not be found.'], 404);
    }

    $schoolPlaceholders = implode(', ', array_fill(0, count($schoolIds), '?'));
    $programStmt = $conn->prepare("
        SELECT program_id, program_name
        FROM programs
        WHERE school_id IN ($schoolPlaceholders)
        ORDER BY program_name, program_id
    ");
    $programStmt->execute($schoolIds);
    $programRows = $programStmt->fetchAll(PDO::FETCH_ASSOC);
    $programs = [];
    $programIndexes = [];
    $programIds = [];
    foreach ($programRows as $programRow) {
        $programId = (int)$programRow['program_id'];
        $programIds[] = $programId;
        $programIndexes[$programId] = count($programs);
        $programs[] = [
            'program_id' => $programId,
            'program_name' => trim((string)($programRow['program_name'] ?? '')) ?: 'Unnamed program',
            'program_directors' => [],
            'interns' => 0,
            'deployed' => 0,
            'assessed_internships' => 0,
            'total_internships' => 0,
            'assessment_completion' => null,
            'average_grade' => null,
        ];
    }

    if ($programIds) {
        $programPlaceholders = implode(', ', array_fill(0, count($programIds), '?'));
        $directorStmt = $conn->prepare("
            SELECT pd.program_id,
                   CONCAT_WS(' ', NULLIF(TRIM(u.user_first_name), ''), NULLIF(TRIM(u.user_last_name), '')) AS director_name
            FROM programdirectors pd
            JOIN schoolusers director_su ON director_su.schooluser_id = pd.schooluser_id
            JOIN users u ON u.user_id = director_su.user_id
            WHERE pd.program_id IN ($programPlaceholders)
              AND COALESCE(u.user_is_archived, 0) = 0
            ORDER BY u.user_last_name, u.user_first_name
        ");
        $directorStmt->execute($programIds);
        foreach ($directorStmt->fetchAll(PDO::FETCH_ASSOC) as $directorRow) {
            $programId = (int)$directorRow['program_id'];
            $directorName = trim((string)($directorRow['director_name'] ?? ''));
            if ($directorName !== '' && isset($programIndexes[$programId])) {
                $index = $programIndexes[$programId];
                if (!in_array($directorName, $programs[$index]['program_directors'], true)) {
                    $programs[$index]['program_directors'][] = $directorName;
                }
            }
        }
    }

    $yearStmt = $conn->prepare("
        SELECT DISTINCT internship.internship_year
        FROM internships internship
        JOIN interns intern ON intern.intern_id = internship.intern_id
        JOIN programs program ON program.program_id = intern.program_id
        JOIN schoolusers student_su ON student_su.schooluser_id = intern.schooluser_id
        JOIN users student ON student.user_id = student_su.user_id
        WHERE program.school_id IN ($schoolPlaceholders)
          AND internship.internship_year IS NOT NULL
          AND internship.internship_year > 0
          AND student.user_role = 'intern'
          AND COALESCE(student.user_is_archived, 0) = 0
        ORDER BY internship.internship_year DESC
    ");
    $yearStmt->execute($schoolIds);
    $availableYears = array_map('intval', array_column($yearStmt->fetchAll(PDO::FETCH_ASSOC), 'internship_year'));
    $latestYear = $availableYears ? $availableYears[0] : null;

    $requestedYear = $_GET['year'] ?? '';
    if (!is_string($requestedYear)) {
        exdDashboardRespond(['status' => 'error', 'message' => 'Select a valid reporting year.'], 400);
    }
    $requestedYear = trim($requestedYear);
    if ($requestedYear !== '' && $requestedYear !== 'latest') {
        if (!preg_match('/^\d{4}$/', $requestedYear) || !in_array((int)$requestedYear, $availableYears, true)) {
            exdDashboardRespond(['status' => 'error', 'message' => 'That reporting year is not available.'], 400);
        }
        $selectedYear = (int)$requestedYear;
    } else {
        $selectedYear = $latestYear;
    }

    $summary = [
        'program_count' => count($programs),
        'interns' => 0,
        'status_counts' => [
            'deployed' => 0,
            'waiting' => 0,
            'needs_placement' => 0,
            'completed' => 0,
            'unlisted' => 0,
        ],
        'total_internships' => 0,
        'assessed_internships' => 0,
        'assessment_completion' => null,
        'average_grade' => null,
    ];
    $students = [];
    $gradeTotal = 0.0;
    $gradeCount = 0;

    if ($programIds) {
        $programPlaceholders = implode(', ', array_fill(0, count($programIds), '?'));
        $internStmt = $conn->prepare("
            SELECT
                intern.intern_id,
                intern.program_id,
                student.user_first_name AS first_name,
                student.user_last_name AS last_name,
                student_su.schooluser_given_id AS student_id,
                internship.internship_id,
                internship.internship_year,
                COALESCE(
                    NULLIF(TRIM(latest_status.status_text), ''),
                    NULLIF(TRIM(directory.directory_status), '')
                ) AS status_text,
                EXISTS (
                    SELECT 1
                    FROM assessmentgrades assessment_grade
                    WHERE assessment_grade.internship_id = internship.internship_id
                      AND assessment_grade.assessment_grade IS NOT NULL
                ) AS has_assessment,
                latest_grade.total_grade
            FROM interns intern
            JOIN programs program ON program.program_id = intern.program_id
            JOIN schoolusers student_su ON student_su.schooluser_id = intern.schooluser_id
            JOIN users student ON student.user_id = student_su.user_id
            LEFT JOIN io_user_details directory ON directory.user_id = student.user_id
            LEFT JOIN internships internship ON internship.internship_id = (
                SELECT candidate.internship_id
                FROM internships candidate
                WHERE candidate.intern_id = intern.intern_id
                  AND (? IS NULL OR candidate.internship_year = ?)
                ORDER BY COALESCE(candidate.internship_year, 0) DESC,
                         candidate.internship_date_started DESC,
                         candidate.internship_id DESC
                LIMIT 1
            )
            LEFT JOIN statuses latest_status ON latest_status.status_id = (
                SELECT status.status_id
                FROM statuses status
                WHERE status.internship_id = internship.internship_id
                ORDER BY status.status_date_created DESC, status.status_id DESC
                LIMIT 1
            )
            LEFT JOIN internshipgrades latest_grade ON latest_grade.internshipgrade_id = (
                SELECT grade.internshipgrade_id
                FROM internshipgrades grade
                WHERE grade.internship_id = internship.internship_id
                ORDER BY grade.internshipgrade_id DESC
                LIMIT 1
            )
            WHERE program.program_id IN ($programPlaceholders)
              AND student.user_role = 'intern'
              AND COALESCE(student.user_is_archived, 0) = 0
            ORDER BY program.program_name, student.user_last_name, student.user_first_name
        ");
        $internStmt->execute(array_merge([$selectedYear, $selectedYear], $programIds));

        foreach ($internStmt->fetchAll(PDO::FETCH_ASSOC) as $internRow) {
            $internshipId = $internRow['internship_id'] === null ? 0 : (int)$internRow['internship_id'];
            if ($selectedYear !== null && $selectedYear !== $latestYear && $internshipId === 0) {
                continue;
            }

            $rawStatus = strtolower(trim((string)($internRow['status_text'] ?? '')));
            if (in_array($rawStatus, ['active', 'deployed', 'ongoing', 'in progress'], true)
                || ($rawStatus === '' && $internshipId > 0)) {
                $statusKey = 'deployed';
                $statusLabel = 'Deployed';
            } elseif (in_array($rawStatus, ['waiting', 'pending'], true)) {
                $statusKey = 'waiting';
                $statusLabel = 'Waiting';
            } elseif (in_array($rawStatus, ['undeployed', 'not started', 'not_started', 'not placed', 'no placement'], true)) {
                $statusKey = 'needs_placement';
                $statusLabel = 'Needs placement';
            } elseif (in_array($rawStatus, ['completed', 'complete'], true)) {
                $statusKey = 'completed';
                $statusLabel = 'Completed';
            } else {
                $statusKey = 'unlisted';
                $statusLabel = $rawStatus === '' ? 'Unlisted' : ucwords($rawStatus);
            }

            $programId = (int)$internRow['program_id'];
            if (!isset($programIndexes[$programId])) {
                continue;
            }
            $programIndex = $programIndexes[$programId];
            $hasAssessment = (int)$internRow['has_assessment'] === 1;
            $grade = $internRow['total_grade'] === null ? null : (float)$internRow['total_grade'];

            $summary['interns']++;
            $summary['status_counts'][$statusKey]++;
            $programs[$programIndex]['interns']++;
            if (isset($programs[$programIndex][$statusKey])) {
                $programs[$programIndex][$statusKey]++;
            }
            if ($internshipId > 0) {
                $summary['total_internships']++;
                $programs[$programIndex]['total_internships']++;
                if ($hasAssessment) {
                    $summary['assessed_internships']++;
                    $programs[$programIndex]['assessed_internships']++;
                }
                if ($grade !== null) {
                    $gradeTotal += $grade;
                    $gradeCount++;
                    $programs[$programIndex]['grade_total'] =
                        ($programs[$programIndex]['grade_total'] ?? 0.0) + $grade;
                    $programs[$programIndex]['grade_count'] =
                        ($programs[$programIndex]['grade_count'] ?? 0) + 1;
                }
            }

            $firstName = trim((string)($internRow['first_name'] ?? ''));
            $lastName = trim((string)($internRow['last_name'] ?? ''));
            $students[] = [
                'student_id' => trim((string)($internRow['student_id'] ?? '')),
                'name' => trim($firstName . ' ' . $lastName),
                'program_id' => $programId,
                'program_name' => $programs[$programIndex]['program_name'],
                'placement_status' => $statusLabel,
                'assessment_status' => $internshipId === 0
                    ? 'No internship record'
                    : ($hasAssessment ? 'Scored' : 'Pending'),
                'internship_year' => $internRow['internship_year'] === null
                    ? null
                    : (int)$internRow['internship_year'],
            ];
        }
    }

    if ($summary['total_internships'] > 0) {
        $summary['assessment_completion'] = (int)round(
            ($summary['assessed_internships'] / $summary['total_internships']) * 100
        );
    }
    if ($gradeCount > 0) {
        $summary['average_grade'] = round($gradeTotal / $gradeCount, 2);
    }

    foreach ($programs as &$program) {
        $program['assessment_completion'] = $program['total_internships'] > 0
            ? (int)round(($program['assessed_internships'] / $program['total_internships']) * 100)
            : null;
        $program['average_grade'] = !empty($program['grade_count'])
            ? round($program['grade_total'] / $program['grade_count'], 2)
            : null;
        unset($program['grade_total'], $program['grade_count']);
    }
    unset($program);

    $photoPath = trim((string)($profile['profile_photo'] ?? ''));
    $photoPrefix = 'uploads/profilephotos/';
    if (strpos($photoPath, $photoPrefix) === 0) {
        $photoName = substr($photoPath, strlen($photoPrefix));
        if ($photoName !== '' && basename($photoName) === $photoName && strpos($photoName, '..') === false) {
            $photoPath = '../../uploads/profilephotos/' . rawurlencode($photoName);
        } else {
            $photoPath = '';
        }
    } else {
        $photoPath = '';
    }

    $notificationStmt = $conn->prepare("
        SELECT
            notification.notif_type AS type,
            notification.notif_message AS message,
            notification.notif_date_created AS created_at,
            recipient.notifrecip_is_read AS is_read
        FROM notificationrecipients recipient
        JOIN notifications notification ON notification.notification_id = recipient.notification_id
        WHERE recipient.user_id = ?
        ORDER BY notification.notif_date_created DESC, recipient.notifrecip_id DESC
        LIMIT 20
    ");
    $notificationStmt->execute([$userId]);
    $notifications = $notificationStmt->fetchAll(PDO::FETCH_ASSOC);
    $unreadCount = 0;
    foreach ($notifications as &$notification) {
        $notification['is_read'] = (int)$notification['is_read'];
        if ($notification['is_read'] === 0) {
            $unreadCount++;
        }
    }
    unset($notification);

    exdDashboardRespond([
        'status' => 'success',
        'data' => [
            'profile' => [
                'first_name' => $profile['user_first_name'] ?? '',
                'last_name' => $profile['user_last_name'] ?? '',
                'email' => $profile['user_email'] ?? '',
                'photo' => $photoPath,
                'schools' => $schoolNames,
            ],
            'available_years' => $availableYears,
            'selected_year' => $selectedYear,
            'programs' => $programs,
            'summary' => $summary,
            'interns' => $students,
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
        ],
    ]);
} catch (PDOException $error) {
    error_log('Executive Director dashboard API error: ' . $error->getMessage());
    exdDashboardRespond(['status' => 'error', 'message' => 'Dashboard data could not be loaded.'], 500);
}
