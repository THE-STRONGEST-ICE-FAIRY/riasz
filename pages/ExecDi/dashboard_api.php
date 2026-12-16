<?php
require_once __DIR__ . '/auth.php';
$userId = requireExecutiveDirector(true);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require '../../utilities/database/database.php';
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function dashboardRespond($payload,$status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function validDashboardDate($value)
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)) {
        return false;
    }

    $date = DateTime::createFromFormat('!Y-m-d',$value);
    return $date !== false && $date->format('Y-m-d') ===$value;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    dashboardRespond(['status' => 'error', 'message' => 'Only GET requests are supported.'], 405);
}

$startDate =$_GET['start_date'] ?? '';
$endDate =$_GET['end_date'] ?? '';
if (!is_string($startDate) || !is_string($endDate)) {
    dashboardRespond(['status' => 'error', 'message' => 'Select a valid academic year date range.'], 400);
}
$startDate = trim($startDate);
$endDate = trim($endDate);
if (($startDate === '') !== ($endDate === '')) {
    dashboardRespond(['status' => 'error', 'message' => 'Select both the start and end dates.'], 400);
}
if ($startDate !== '' && (!validDashboardDate($startDate) || !validDashboardDate($endDate) || $startDate >$endDate)) {
    dashboardRespond(['status' => 'error', 'message' => 'Select a valid academic year date range.'], 400);
}

try {
    $roleStmt =$conn->prepare("
        SELECT user_role
        FROM users
        WHERE user_id = ? AND COALESCE(user_is_archived, 0) = 0
        LIMIT 1
    ");
    $roleStmt->execute([$userId]);
    $databaseRole = strtolower(trim((string)$roleStmt->fetchColumn()));
    if (!in_array($databaseRole, ['executive', 'executive director'], true)) {
        dashboardRespond(['status' => 'error', 'message' => 'This account is not an active executive director.'], 403);
    }

    $profileStmt =$conn->prepare("
        SELECT
            u.user_first_name,
            u.user_last_name,
            u.user_email,
            su.profile_photo
        FROM users u
        LEFT JOIN schoolusers su ON su.user_id = u.user_id
        WHERE u.user_id = ?
        LIMIT 1
    ");
    $profileStmt->execute([$userId]);
    $profile =$profileStmt->fetch(PDO::FETCH_ASSOC);
    if (!$profile) {
        dashboardRespond(['status' => 'error', 'message' => 'Executive director profile could not be found.'], 404);
    }

    $schoolStmt =$conn->prepare("
        SELECT DISTINCT s.school_id, s.school_name
        FROM executivedirectors ed
        JOIN schoolusers su ON su.schooluser_id = ed.schooluser_id
        JOIN schools s ON s.school_id = ed.school_id
        WHERE su.user_id = ?
        ORDER BY s.school_name
    ");
    $schoolStmt->execute([$userId]);
    $schools =$schoolStmt->fetchAll(PDO::FETCH_ASSOC);
    $schoolIds = array_map('intval', array_column($schools, 'school_id'));

    $programs = [];
    if ($schoolIds) {
        $schoolPlaceholders = implode(',', array_fill(0, count($schoolIds), '?'));
        $programStmt =$conn->prepare("
            SELECT DISTINCT p.program_id, p.program_name
            FROM programs p
            WHERE p.school_id IN ($schoolPlaceholders)
            ORDER BY p.program_name
        ");
        $programStmt->execute($schoolIds);
        $programs =$programStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    $programIds = array_map('intval', array_column($programs, 'program_id'));

    $photoPath = trim((string)($profile['profile_photo'] ?? ''));$photoPrefix = 'uploads/profilephotos/';
    if (strpos($photoPath, $photoPrefix) === 0) {$photoName = substr($photoPath, strlen($photoPrefix));
        if ($photoName !== '' && basename($photoName) === $photoName && strpos($photoName, '..') === false) {
            $photoPath = '../../uploads/profilephotos/' . rawurlencode($photoName);
        } else {
            $photoPath = '';
        }
    } else {
        $photoPath = '';
    }

    $statusCounts = [ 'deployed' => 0, 'waiting' => 0, 'undeployed' => 0, 'unlisted' => 0, ];$totalInternships = 0;
    $assessedInternships = 0;
    $gradeTotal = 0.0;
    $gradeCount = 0;

    if ($programIds) {
        $programPlaceholders = implode(',', array_fill(0, count($programIds), '?'));
        $internStmt =$conn->prepare("
            SELECT
                i.intern_id,
                COALESCE(
                    NULLIF(TRIM(latest_status.status_text), ''),
                    NULLIF(TRIM(directory.directory_status), '')
                ) AS deployment_status,
                ip.internship_id,
                EXISTS (
                    SELECT 1
                    FROM assessmentgrades ag
                    WHERE ag.internship_id = ip.internship_id
                      AND ag.assessment_grade IS NOT NULL
                ) AS has_assessment,
                latest_grade.total_grade
            FROM interns i
            JOIN schoolusers intern_su ON intern_su.schooluser_id = i.schooluser_id
            JOIN users intern_user ON intern_user.user_id = intern_su.user_id
            LEFT JOIN io_user_details directory ON directory.user_id = intern_user.user_id
            LEFT JOIN internships ip ON ip.internship_id = (
                SELECT ip2.internship_id
                FROM internships ip2
                WHERE ip2.intern_id = i.intern_id
                ORDER BY COALESCE(ip2.internship_year, 0) DESC,
                         ip2.internship_date_started DESC,
                         ip2.internship_id DESC
                LIMIT 1
            )
            LEFT JOIN statuses latest_status ON latest_status.status_id = (
                SELECT st.status_id
                FROM statuses st
                WHERE st.internship_id = ip.internship_id
                ORDER BY st.status_date_created DESC, st.status_id DESC
                LIMIT 1
            )
            LEFT JOIN internshipgrades latest_grade ON latest_grade.internshipgrade_id = (
                SELECT ig.internshipgrade_id
                FROM internshipgrades ig
                WHERE ig.internship_id = ip.internship_id
                ORDER BY ig.internshipgrade_id DESC
                LIMIT 1
            )
            WHERE i.program_id IN ($programPlaceholders)
              AND intern_user.user_role = 'intern'
              AND COALESCE(intern_user.user_is_archived, 0) = 0
        ");
        $internStmt->execute($programIds);

        foreach ($internStmt->fetchAll(PDO::FETCH_ASSOC) as$intern) {
            $status = strtolower(trim((string)($intern['deployment_status'] ?? '')));
            $hasInternship =$intern['internship_id'] !== null;

            if (in_array($status, ['active', 'deployed'], true) || ($status === '' && $hasInternship)) {$statusCounts['deployed']++;


            } elseif ($status === 'waiting') {$statusCounts['waiting']++;
            } elseif ($status === 'undeployed') {$statusCounts['undeployed']++;
            } else {
                $statusCounts['unlisted']++;
            }

            if ($hasInternship) {$totalInternships++;
                if ((int)$intern['has_assessment'] === 1) {$assessedInternships++;
                }
            }

            if ($intern['total_grade'] !== null) {$gradeTotal += (float)$intern['total_grade'];$gradeCount++;
            }
        }
    }

    $eventQuery = "
        SELECT
            e.event_date AS date,
            e.event_title AS title,
            e.event_description AS description,
            TIME_FORMAT(d.start_time, '%H:%i') AS start_time,
            TIME_FORMAT(d.end_time, '%H:%i') AS end_time
        FROM events e
        LEFT JOIN io_dashboard_event_details d ON d.event_id = e.event_id
        WHERE (
              d.event_id IS NULL
              OR EXISTS (
                  SELECT 1
                  FROM eventrecipients er
                  WHERE er.event_id = e.event_id AND er.user_id = ?
              )
              OR d.target_program_id IN (
                  SELECT p.program_id
                  FROM executivedirectors ed
                  JOIN schoolusers ed_su ON ed_su.schooluser_id = ed.schooluser_id
                  JOIN programs p ON p.school_id = ed.school_id
                  WHERE ed_su.user_id = ?
              )
              OR (
                  d.target_role IN ('executive', 'program')
                  AND d.target_program_id IS NULL
                  AND (
                      d.target_school_id IS NULL
                      OR d.target_school_id IN (
                          SELECT ed.school_id
                          FROM executivedirectors ed
                          JOIN schoolusers ed_su ON ed_su.schooluser_id = ed.schooluser_id
                          WHERE ed_su.user_id = ?
                      )
                  )
              )
          )
    ";
    $eventParams = [$userId, $userId,$userId];
    if ($startDate !== '') {$eventQuery .= ' AND e.event_date BETWEEN ? AND ?';
        $eventParams[] =$startDate;
        $eventParams[] =$endDate;
    } else {
        $eventQuery .= ' AND e.event_date >= CURDATE()';
    }
    $eventQuery .= ' ORDER BY e.event_date, e.event_id DESC LIMIT 100';

    $eventStmt = $conn->prepare($eventQuery);
    $eventStmt->execute($eventParams);
    $events =$eventStmt->fetchAll(PDO::FETCH_ASSOC);

    $notificationStmt = $conn->prepare("
        SELECT
            n.notif_type AS type,
            n.notif_message AS message,
            n.notif_date_created AS created_at,
            nr.notifrecip_is_read AS is_read
        FROM notificationrecipients nr
        JOIN notifications n ON n.notification_id = nr.notification_id
        WHERE nr.user_id = ?
        ORDER BY n.notif_date_created DESC, nr.notifrecip_id DESC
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

    dashboardRespond([
        'status' => 'success',
        'data' => [
            'profile' => [
                'first_name' => $profile['user_first_name'] ?? '',
                'last_name' => $profile['user_last_name'] ?? '',
                'email' => $profile['user_email'] ?? '',
                'photo' => $photoPath,
                'schools' => array_values(array_filter(array_column($schools, 'school_name'))),
                'programs' => array_values(array_filter(array_column($programs, 'program_name'))),
            ],
            'summary' => [
                'interns' => array_sum($statusCounts),
                'status_counts' => $statusCounts,
                'total_internships' => $totalInternships,
                'assessed_internships' => $assessedInternships,
                'assessment_completion' => $totalInternships > 0
                    ? (int)round(($assessedInternships / $totalInternships) * 100)
                    : null,
                'average_grade' => $gradeCount > 0 ? round($gradeTotal / $gradeCount, 2) : null,
            ],
            'events' => $events,
            'event_range' => $startDate !== '' ? ['start' => $startDate, 'end' =>$endDate] : null,
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
        ],
    ]);
} catch (PDOException $error) {
    error_log('Executive Director dashboard API error: ' . $error->getMessage());
    dashboardRespond(['status' => 'error', 'message' => 'Dashboard data could not be loaded.'], 500);
}
