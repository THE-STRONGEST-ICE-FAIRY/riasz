<?php
require_once __DIR__ . '/auth.php';
$userId = requireProgramDirector(true);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../../utilities/database/database.php';
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function masterListRespond($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    masterListRespond(['status' => 'error', 'message' => 'Only GET requests are supported.'], 405);
}

try {
    $roleStmt = $conn->prepare("
        SELECT user_role
        FROM users
        WHERE user_id = ? AND COALESCE(user_is_archived, 0) = 0
        LIMIT 1
    ");
    $roleStmt->execute([$userId]);
    $role = strtolower(trim((string)$roleStmt->fetchColumn()));
    if (!in_array($role, ['program', 'program director'], true)) {
        masterListRespond(['status' => 'error', 'message' => 'This account is not an active program director.'], 403);
    }

    $programStmt = $conn->prepare("
        SELECT DISTINCT p.program_id, p.program_name
        FROM programdirectors pd
        JOIN schoolusers pd_su ON pd_su.schooluser_id = pd.schooluser_id
        JOIN programs p ON p.program_id = pd.program_id
        WHERE pd_su.user_id = ?
        ORDER BY p.program_name
    ");
    $programStmt->execute([$userId]);
    $programs = $programStmt->fetchAll(PDO::FETCH_ASSOC);

    $internStmt = $conn->prepare("
        SELECT
            i.intern_id,
            u.user_first_name,
            u.user_last_name,
            u.user_email,
            p.program_name,
            TRIM(CONCAT(COALESCE(supervisor_user.user_first_name, ''), ' ', COALESCE(supervisor_user.user_last_name, ''))) AS supervisor_name,
            COALESCE(
                NULLIF(TRIM(latest_status.status_text), ''),
                NULLIF(TRIM(directory.directory_status), ''),
                CASE WHEN ip.internship_id IS NOT NULL THEN 'Active' ELSE 'Unlisted' END
            ) AS intern_status,
            COALESCE(
                NULLIF(TRIM(company.company_name), ''),
                NULLIF(TRIM(directory.company_name), ''),
                '—'
            ) AS company_name
        FROM interns i
        JOIN programs p ON p.program_id = i.program_id
        JOIN schoolusers intern_su ON intern_su.schooluser_id = i.schooluser_id
        JOIN users u ON u.user_id = intern_su.user_id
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
        LEFT JOIN supervisors supervisor ON supervisor.supervisor_id = ip.supervisor_id
        LEFT JOIN users supervisor_user ON supervisor_user.user_id = supervisor.user_id
        LEFT JOIN departments department ON department.department_id = supervisor.department_id
        LEFT JOIN companies company ON company.company_id = department.company_id
        WHERE u.user_role = 'intern'
          AND COALESCE(u.user_is_archived, 0) = 0
          AND EXISTS (
              SELECT 1
              FROM programdirectors assigned_pd
              JOIN schoolusers assigned_su ON assigned_su.schooluser_id = assigned_pd.schooluser_id
              WHERE assigned_pd.program_id = i.program_id
                AND assigned_su.user_id = ?
          )
        ORDER BY u.user_last_name, u.user_first_name, i.intern_id
    ");
    $internStmt->execute([$userId]);
    $interns = $internStmt->fetchAll(PDO::FETCH_ASSOC);

    $industryPartnerStmt = $conn->prepare("
        SELECT DISTINCT
            partner.user_id,
            partner.user_first_name,
            partner.user_last_name,
            partner.user_email,
            supervisor.supervisor_jobrole,
            department.department_name,
            company.company_name,
            company.company_email,
            company.company_address,
            company.company_website,
            company.partnership_status
        FROM users partner
        LEFT JOIN supervisors supervisor ON supervisor.user_id = partner.user_id
        LEFT JOIN departments department ON department.department_id = supervisor.department_id
        LEFT JOIN companies company ON company.company_id = department.company_id
        WHERE partner.user_role = 'supervisor'
          AND COALESCE(partner.user_is_archived, 0) = 0
          AND EXISTS (
              SELECT 1
              FROM internships placement
              JOIN interns assigned_intern ON assigned_intern.intern_id = placement.intern_id
              JOIN schoolusers intern_su ON intern_su.schooluser_id = assigned_intern.schooluser_id
              JOIN users intern_user ON intern_user.user_id = intern_su.user_id
              WHERE placement.supervisor_id = supervisor.supervisor_id
                AND placement.internship_id = (
                    SELECT latest.internship_id
                    FROM internships latest
                    WHERE latest.intern_id = assigned_intern.intern_id
                    ORDER BY COALESCE(latest.internship_year, 0) DESC,
                             latest.internship_date_started DESC,
                             latest.internship_id DESC
                    LIMIT 1
                )
                AND assigned_intern.program_id IN (
                    SELECT assigned_pd.program_id
                    FROM programdirectors assigned_pd
                    JOIN schoolusers assigned_pd_su ON assigned_pd_su.schooluser_id = assigned_pd.schooluser_id
                    WHERE assigned_pd_su.user_id = ?
                )
                AND intern_user.user_role = 'intern'
                AND COALESCE(intern_user.user_is_archived, 0) = 0
          )
        ORDER BY partner.user_last_name, partner.user_first_name, company.company_name
    ");
    $industryPartnerStmt->execute([$userId]);
    $industryPartners = $industryPartnerStmt->fetchAll(PDO::FETCH_ASSOC);

    $officers = [];
    $programIds = array_map('intval', array_column($programs, 'program_id'));
    if ($programIds) {
        $programPlaceholders = implode(',', array_fill(0, count($programIds), '?'));

        $officerStmt = $conn->prepare("
            SELECT
                officer.user_id,
                officer.user_first_name,
                officer.user_last_name,
                officer.user_email,
                io_details.school_name,
                COUNT(DISTINCT i.intern_id) AS intern_count
            FROM interns i
            JOIN schoolusers intern_su ON intern_su.schooluser_id = i.schooluser_id
            JOIN users intern_user ON intern_user.user_id = intern_su.user_id
            JOIN internships ip ON ip.intern_id = i.intern_id
            JOIN internshipofficers io ON io.io_id = ip.io_id
            JOIN io_user_details io_details ON io_details.io_id = io.io_id
            JOIN users officer ON officer.user_id = io_details.user_id
            WHERE i.program_id IN ($programPlaceholders)
              AND intern_user.user_role = 'intern'
              AND COALESCE(intern_user.user_is_archived, 0) = 0
              AND officer.user_role = 'officer'
              AND COALESCE(officer.user_is_archived, 0) = 0
            GROUP BY
                officer.user_id,
                officer.user_first_name,
                officer.user_last_name,
                officer.user_email,
                io_details.school_name
            ORDER BY officer.user_last_name, officer.user_first_name
        ");
        $officerStmt->execute($programIds);
        $officers = $officerStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    masterListRespond([
        'status' => 'success',
        'programs' => array_map(static function ($program) {
            return [
                'program_id' => (int)$program['program_id'],
                'program_name' => $program['program_name'],
            ];
        }, $programs),
        'interns' => $interns,
        'industry_partners' => $industryPartners,
        'officers' => $officers,
    ]);
} catch (Throwable $e) {
    error_log('[PD master list] ' . $e->getMessage());
    masterListRespond(['status' => 'error', 'message' => 'Could not load the master list.'], 500);
}
