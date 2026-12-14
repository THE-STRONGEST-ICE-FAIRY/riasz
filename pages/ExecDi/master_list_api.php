<?php
require_once __DIR__ . '/auth.php';
$userId = requireExecutiveDirector(true);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../../utilities/database/database.php';
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function edMasterRespond($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function edNormalizePlacementStatus($rawStatus, $hasInternship)
{
    $normalized = strtolower(trim((string)$rawStatus));
    if (in_array($normalized, ['active', 'deployed'], true) || ($normalized === '' && $hasInternship)) {
        return ['key' => 'deployed', 'label' => 'Deployed', 'tone' => 'success'];
    }
    if ($normalized === 'waiting') {
        return ['key' => 'waiting', 'label' => 'Waiting', 'tone' => 'info'];
    }
    if (in_array($normalized, ['undeployed', 'needs placement', 'unplaced'], true)) {
        return ['key' => 'needs_placement', 'label' => 'Needs placement', 'tone' => 'danger'];
    }
    return ['key' => 'unlisted', 'label' => 'Unlisted', 'tone' => 'muted'];
}

function edNormalizeAssessmentStatus($hasInternship, $hasAssessment)
{
    if (!$hasInternship) {
        return ['key' => 'no_record', 'label' => 'No internship record', 'tone' => 'muted'];
    }
    if ($hasAssessment) {
        return ['key' => 'assessed', 'label' => 'Assessed', 'tone' => 'success'];
    }
    return ['key' => 'pending', 'label' => 'Pending', 'tone' => 'info'];
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    edMasterRespond(['status' => 'error', 'message' => 'Only GET requests are supported.'], 405);
}

try {
    $roleStmt = $conn->prepare("
        SELECT user_role
        FROM users
        WHERE user_id = ? AND COALESCE(user_is_archived, 0) = 0
        LIMIT 1
    ");
    $roleStmt->execute([$userId]);
    $dbRole = strtolower(trim((string)$roleStmt->fetchColumn()));
    if (!in_array($dbRole, ['executive', 'executive director'], true)) {
        edMasterRespond(['status' => 'error', 'message' => 'This account is not an active executive director.'], 403);
    }

    $programStmt = $conn->prepare("
        SELECT DISTINCT p.program_id, p.program_name, s.school_name
        FROM executivedirectors ed
        JOIN schoolusers ed_su ON ed_su.schooluser_id = ed.schooluser_id
        JOIN programs p ON p.school_id = ed.school_id
        LEFT JOIN schools s ON s.school_id = p.school_id
        WHERE ed_su.user_id = ?
        ORDER BY p.program_name
    ");
    $programStmt->execute([$userId]);
    $programs = $programStmt->fetchAll(PDO::FETCH_ASSOC);
    $programIds = array_map(static fn($p) => (int)$p['program_id'], $programs);

    $rawRows = [];
    if ($programIds) {
        $placeholders = implode(',', array_fill(0, count($programIds), '?'));
        $internStmt = $conn->prepare("
            SELECT
                i.intern_id,
                i.program_id,
                p.program_name,
                u.user_id,
                su.schooluser_given_id AS student_number,
                u.user_first_name,
                u.user_last_name,
                u.user_email,
                COALESCE(
                    NULLIF(TRIM(latest_status.status_text), ''),
                    NULLIF(TRIM(directory.directory_status), '')
                ) AS raw_status,
                ip.internship_id,
                ip.internship_year,
                ip.internship_date_started,
                ip.internship_date_ended,
                EXISTS (
                    SELECT 1
                    FROM assessmentgrades ag
                    WHERE ag.internship_id = ip.internship_id
                      AND ag.assessment_grade IS NOT NULL
                ) AS has_assessment,
                latest_grade.total_grade
            FROM interns i
            JOIN programs p ON p.program_id = i.program_id
            JOIN schoolusers su ON su.schooluser_id = i.schooluser_id
            JOIN users u ON u.user_id = su.user_id
            LEFT JOIN io_user_details directory ON directory.user_id = u.user_id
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
            WHERE i.program_id IN ($placeholders)
              AND u.user_role = 'intern'
              AND COALESCE(u.user_is_archived, 0) = 0
            ORDER BY p.program_name, u.user_last_name, u.user_first_name, su.schooluser_given_id
        ");
        $internStmt->execute($programIds);
        $rawRows = $internStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $yearsSet = [];
    $allInterns = [];
    foreach ($rawRows as $row) {
        $hasInternship = $row['internship_id'] !== null;
        $hasAssessment = $hasInternship && (int)$row['has_assessment'] === 1;
        $placement = edNormalizePlacementStatus($row['raw_status'] ?? '', $hasInternship);
        $assessment = edNormalizeAssessmentStatus($hasInternship, $hasAssessment);

        $yearNum = ($row['internship_year'] !== null && (int)$row['internship_year'] > 0)
            ? (int)$row['internship_year']
            : null;
        if ($yearNum !== null) {
            $yearsSet[$yearNum] = true;
        }

        $fullName = trim(trim((string)($row['user_first_name'] ?? '')) . ' ' . trim((string)($row['user_last_name'] ?? '')));
        if ($fullName === '') {
            $fullName = 'Unnamed Student';
        }

        $allInterns[] = [
            'user_id' => (int)$row['user_id'],
            'intern_id' => (int)$row['intern_id'],
            'program_id' => (int)$row['program_id'],
            'program_name' => (string)$row['program_name'],
            'student_number' => (string)($row['student_number'] ?? ''),
            'name' => $fullName,
            'email' => (string)($row['user_email'] ?? ''),
            'placement_status_key' => $placement['key'],
            'placement_status' => $placement['label'],
            'placement_tone' => $placement['tone'],
            'assessment_status_key' => $assessment['key'],
            'assessment_status' => $assessment['label'],
            'assessment_tone' => $assessment['tone'],
            'internship_year' => $yearNum,
            'reporting_year_label' => $yearNum !== null ? "AY {$yearNum}" : 'Not recorded',
            'date_started' => $row['internship_date_started'] ?: null,
            'date_ended' => $row['internship_date_ended'] ?: null,
            'total_grade' => $row['total_grade'] !== null ? round((float)$row['total_grade'], 2) : null,
        ];
    }

    krsort($yearsSet);
    $availableYears = array_keys($yearsSet);
    $latestYear = $availableYears[0] ?? null;

    $search = strtolower(trim((string)($_GET['search'] ?? '')));
    $programFilter = trim((string)($_GET['program_id'] ?? 'all'));
    $placementFilter = strtolower(trim((string)($_GET['placement_status'] ?? 'all')));
    $assessmentFilter = strtolower(trim((string)($_GET['assessment_status'] ?? 'all')));
    $yearParam = trim((string)($_GET['year'] ?? 'latest'));

    $selectedYearKey = 'all';
    if ($yearParam === '' || $yearParam === 'latest') {
        $selectedYearKey = $latestYear !== null ? (string)$latestYear : 'all';
    } elseif ($yearParam !== 'all' && ctype_digit($yearParam)) {
        $selectedYearKey = (string)(int)$yearParam;
    }

    $filtered = array_values(array_filter($allInterns, static function ($intern) use ($search, $programFilter, $placementFilter, $assessmentFilter, $selectedYearKey) {
        if ($selectedYearKey !== 'all' && (string)($intern['internship_year'] ?? '') !== $selectedYearKey) {
            return false;
        }
        if ($programFilter !== '' && $programFilter !== 'all' && (string)$intern['program_id'] !== $programFilter) {
            return false;
        }
        if ($placementFilter !== '' && $placementFilter !== 'all' && $intern['placement_status_key'] !== $placementFilter) {
            return false;
        }
        if ($assessmentFilter !== '' && $assessmentFilter !== 'all' && $intern['assessment_status_key'] !== $assessmentFilter) {
            return false;
        }
        if ($search !== '') {
            $haystack = strtolower($intern['name'] . ' ' . $intern['student_number'] . ' ' . $intern['program_name']);
            if (strpos($haystack, $search) === false) {
                return false;
            }
        }
        return true;
    }));

    edMasterRespond([
        'status' => 'success',
        'data' => [
            'programs' => array_map(static fn($p) => [
                'program_id' => (int)$p['program_id'],
                'program_name' => (string)$p['program_name'],
                'school_name' => (string)($p['school_name'] ?? ''),
            ], $programs),
            'available_years' => $availableYears,
            'latest_year' => $latestYear,
            'selected_year' => $selectedYearKey,
            'total_count' => count($allInterns),
            'filtered_count' => count($filtered),
            'interns' => $filtered,
        ],
    ]);
} catch (PDOException $error) {
    error_log('ED master_list_api error: ' . $error->getMessage());
    edMasterRespond(['status' => 'error', 'message' => 'Master list could not be loaded.'], 500);
}
