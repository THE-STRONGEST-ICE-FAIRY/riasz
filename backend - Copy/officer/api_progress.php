<?php
require '../../utilities/database/database.php';
header("Content-Type: application/json");

$action = $_GET['action'] ?? '';

function rjson($d) { echo json_encode($d); exit; }

try {
    if ($action === 'dashboard') {
        $year = $_GET['year'] ?? null;
        $schoolId = $_GET['school_id'] ?? null;
        $programId = $_GET['program_id'] ?? null;

        $where = [];
        $params = [];
        if ($year)     { $where[] = 'i.internship_year = ?'; $params[] = $year; }
        if ($programId){ $where[] = 'inr.program_id = ?';    $params[] = $programId; }
        if ($schoolId) { $where[] = 'p.school_id = ?';       $params[] = $schoolId; }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // NOTE: `internships` has no direct school/program column, so "in scope"
        // uses the intern's program. For deployment queries we filter deployed
        // rows through the same join. Non-deployed interns are still counted.
        $stmt = $conn->prepare("
            SELECT
              COUNT(DISTINCT inr.intern_id) AS total_interns,
              COUNT(DISTINCT CASE WHEN i.internship_id IS NOT NULL THEN inr.intern_id END) AS deployed
            FROM interns inr
            JOIN programs p ON inr.program_id = p.program_id
            LEFT JOIN internships i ON i.intern_id = inr.intern_id
            $whereSql
        ");
        $stmt->execute($params);
        $base = $stmt->fetch(PDO::FETCH_ASSOC);

        // By school
        $stmt = $conn->prepare("
            SELECT s.school_name,
                   COUNT(DISTINCT inr.intern_id) AS total,
                   COUNT(DISTINCT CASE WHEN i.internship_id IS NOT NULL THEN inr.intern_id END) AS deployed
            FROM interns inr
            JOIN programs p ON inr.program_id = p.program_id
            JOIN schools s ON p.school_id = s.school_id
            LEFT JOIN internships i ON i.intern_id = inr.intern_id
            $whereSql
            GROUP BY s.school_id, s.school_name
            ORDER BY s.school_name
        ");
        $stmt->execute($params);
        $bySchool = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Grading status (based on internshipgrades + internships)
        $stmt = $conn->prepare("
            SELECT
              COUNT(DISTINCT i.internship_id) AS total,
              COUNT(DISTINCT CASE WHEN ig.supervisor_grade IS NOT NULL THEN i.internship_id END) AS supervisor_graded,
              COUNT(DISTINCT CASE WHEN ig.io_grade IS NOT NULL THEN i.internship_id END) AS io_graded,
              COUNT(DISTINCT CASE WHEN ig.total_grade IS NOT NULL THEN i.internship_id END) AS total_graded
            FROM internships i
            JOIN interns inr ON i.intern_id = inr.intern_id
            JOIN programs p ON inr.program_id = p.program_id
            LEFT JOIN internshipgrades ig ON ig.internship_id = i.internship_id
            $whereSql
        ");
        $stmt->execute($params);
        $grading = $stmt->fetch(PDO::FETCH_ASSOC);

        // Distinct year list (for filter dropdowns)
        $stmt = $conn->query("SELECT DISTINCT internship_year AS y FROM internships WHERE internship_year IS NOT NULL ORDER BY y DESC");
        $years = array_map(fn($r) => (int)$r['y'], $stmt->fetchAll(PDO::FETCH_ASSOC));

        rjson([
            'success' => true,
            'data' => [
                'total_interns' => (int)$base['total_interns'],
                'deployed'      => (int)$base['deployed'],
                'undeployed'    => max(0, (int)$base['total_interns'] - (int)$base['deployed']),
                'by_school'     => $bySchool,
                'grading'       => [
                    'total'              => (int)$grading['total'],
                    'supervisor_graded'  => (int)$grading['supervisor_graded'],
                    'io_graded'          => (int)$grading['io_graded'],
                    'total_graded'       => (int)$grading['total_graded'],
                ],
                'years' => $years,
            ]
        ]);
    }

    if ($action === 'events') {
        $stmt = $conn->query("SELECT * FROM events ORDER BY event_date DESC LIMIT 8");
        rjson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($action === 'activity') {
        $stmt = $conn->query("
            SELECT ul.userlog_id, ul.userlog_type, ul.userlog_timestamp, ul.userlog_ip_address,
                   u.user_first_name, u.user_last_name
            FROM userlogs ul
            LEFT JOIN users u ON ul.user_id = u.user_id
            ORDER BY ul.userlog_timestamp DESC
            LIMIT 15
        ");
        rjson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($action === 'notifications') {
        $stmt = $conn->query("
            SELECT n.notification_id, n.notif_type, n.notif_message, n.notif_date_created,
                   u.user_first_name, u.user_last_name
            FROM notifications n
            LEFT JOIN users u ON n.user_id = u.user_id
            ORDER BY n.notif_date_created DESC
            LIMIT 10
        ");
        rjson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    rjson(['success' => false, 'message' => 'Unknown action']);
} catch (Exception $e) {
    rjson(['success' => false, 'message' => $e->getMessage()]);
}