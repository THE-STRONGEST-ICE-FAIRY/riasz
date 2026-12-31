<?php
require_once __DIR__ . '/../../core/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Download must stream a file, so it runs before the JSON header.
if ($action === 'download') {
    $id = $_GET['id'] ?? null;
    if (!$id) { http_response_code(400); exit; }
    $stmt = $conn->prepare("SELECT * FROM reports WHERE report_id = ?");
    $stmt->execute([$id]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$r || !$r['report_file_path'] || !is_file($r['report_file_path'])) {
        http_response_code(404); exit;
    }
    try {
        $stmt = $conn->prepare("INSERT INTO userlogs (user_id, userlog_type, userlog_device_info) VALUES (NULL, 'report_download', ?)");
        $stmt->execute([json_encode(['report_id' => (int)$id])]);
    } catch (Exception $e) { /* logging is best-effort */ }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . basename($r['report_file_path']) . '"');
    header('Content-Length: ' . filesize($r['report_file_path']));
    readfile($r['report_file_path']);
    exit;
}

header("Content-Type: application/json");

function rjson($d) { echo json_encode($d); exit; }

try {
    if ($method === 'GET') {
        if ($action === 'list') {
            $stmt = $conn->query("SELECT * FROM reports ORDER BY report_is_archived ASC, report_date_created DESC");
            rjson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }
        rjson(['success' => false, 'message' => 'Unknown action']);
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents("php://input"), true);

        if ($action === 'create') {
            $title = trim((string)($input['title'] ?? ''));
            $type  = (string)($input['type'] ?? 'Other');
            $year  = $input['year'] ?? null;
            $schoolId = $input['school_id'] ?? null;
            $programId = $input['program_id'] ?? null;
            $remarks = $input['remarks'] ?? null;

            if ($title === '') rjson(['success' => false, 'message' => 'Report title is required.']);

            $csv = generateReport($conn, $type, $year, $schoolId, $programId);

            $dir = __DIR__ . '/../../../../uploads/reports';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $filename = 'report_' . preg_replace('/[^A-Za-z0-9]+/', '_', $type) . '_' . date('Ymd_His') . '.csv';
            $filepath = $dir . '/' . $filename;
            if (file_put_contents($filepath, $csv) === false) {
                rjson(['success' => false, 'message' => 'Could not write the report file. Check permissions on uploads/reports/.']);
            }

            $stmt = $conn->prepare("
                INSERT INTO reports
                  (report_title, report_year, report_intern_year, report_filename,
                   report_file_path, report_date_created, report_remarks_text, io_id, report_is_archived)
                VALUES (?, ?, ?, ?, ?, NOW(), ?, NULL, 0)
            ");
            $stmt->execute([$title, $year ?: null, $year ?: null, $filename, $filepath, $remarks]);
            rjson(['success' => true, 'report_id' => $conn->lastInsertId()]);
        }

        if ($action === 'update') {
            $id = $input['report_id'] ?? null;
            if (!$id) rjson(['success' => false, 'message' => 'Missing id']);
            $stmt = $conn->prepare("UPDATE reports SET report_title = COALESCE(?, report_title), report_remarks_text = COALESCE(?, report_remarks_text) WHERE report_id = ?");
            $stmt->execute([$input['title'] ?? null, $input['remarks'] ?? null, $id]);
            rjson(['success' => true]);
        }

        if ($action === 'archive') {
            $id = $input['report_id'] ?? null;
            if (!$id) rjson(['success' => false, 'message' => 'Missing id']);
            $stmt = $conn->prepare("UPDATE reports SET report_is_archived = 1 WHERE report_id = ?");
            $stmt->execute([$id]);
            rjson(['success' => true]);
        }

        rjson(['success' => false, 'message' => 'Unknown action']);
    }
} catch (Exception $e) {
    rjson(['success' => false, 'message' => $e->getMessage()]);
}

function generateReport($conn, $type, $year, $schoolId, $programId) {
    $lines = [];
    $q = function ($sql, $params = []) use ($conn) {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    };

    $scopeSql = '';
    $scopeParams = [];
    if ($year) { $scopeSql .= " AND i.internship_year = ?"; $scopeParams[] = $year; }
    if ($schoolId) { $scopeSql .= " AND s.school_id = ?"; $scopeParams[] = $schoolId; }
    if ($programId) { $scopeSql .= " AND p.program_id = ?"; $scopeParams[] = $programId; }

    if ($type === 'DR' || $type === 'All') {
        $lines[] = ['Deployment Report' . ($year ? " — {$year}" : '')];
        $lines[] = ['Intern Name', 'Email', 'School', 'Program', 'Company', 'Department',
                    'Internship Year', 'Date Started', 'Date Ended', 'Job Role'];
        $stmt = $q("
            SELECT CONCAT(u.user_first_name, ' ', u.user_last_name), u.user_email,
                   s.school_name, p.program_name, c.company_name, d.department_name,
                   i.internship_year, i.internship_date_started, i.internship_date_ended, i.internship_job_role
            FROM internships i
            JOIN interns inr ON i.intern_id = inr.intern_id
            JOIN schoolusers su ON inr.schooluser_id = su.schooluser_id
            JOIN users u ON su.user_id = u.user_id
            JOIN programs p ON inr.program_id = p.program_id
            JOIN schools s ON p.school_id = s.school_id
            LEFT JOIN supervisors sup ON i.supervisor_id = sup.supervisor_id
            LEFT JOIN departments d ON sup.department_id = d.department_id
            LEFT JOIN companies c ON d.company_id = c.company_id
            WHERE 1=1 $scopeSql
            ORDER BY u.user_last_name, u.user_first_name
        ", $scopeParams);
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) $lines[] = $row;
        if ($type === 'DR') { $lines[] = []; }
    }

    if ($type === 'IR' || $type === 'All') {
        $lines[] = ['Industry Report'];
        $lines[] = ['Company', 'Email', 'Website', 'Partnership Status', 'Max Intern Slots', 'Departments'];
        $stmt = $q("
            SELECT c.company_name, c.company_email, c.company_website,
                   c.partnership_status, c.max_internslots,
                   COUNT(d.department_id)
            FROM companies c
            LEFT JOIN departments d ON c.company_id = d.company_id
            GROUP BY c.company_id
            ORDER BY c.company_name
        ");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) $lines[] = $row;
        if ($type === 'IR') { $lines[] = []; }
    }

    if ($type === 'SR' || $type === 'All') {
        $lines[] = ['Status Report'];
        $lines[] = ['Metric', 'Value'];
        $total = (int)$conn->query("SELECT COUNT(*) FROM interns")->fetchColumn();
        $deployed = (int)$conn->query("SELECT COUNT(DISTINCT intern_id) FROM internships")->fetchColumn();
        $lines[] = ['Total interns', $total];
        $lines[] = ['Deployed', $deployed];
        $lines[] = ['Undeployed', max(0, $total - $deployed)];
        if ($type === 'SR') { $lines[] = []; }
    }

    if ($type === 'IATAR' || $type === 'All') {
        $lines[] = ['Internship Assessment Trend Analysis'];
        $lines[] = ['Intern', 'Internship Year', 'Assessment Count', 'Avg Grade', 'Supervisor Grade', 'IO Grade', 'Total Grade'];
        $stmt = $q("
            SELECT CONCAT(u.user_first_name, ' ', u.user_last_name), i.internship_year,
                   COUNT(DISTINCT ag.assessment_grade_id), AVG(ag.assessment_grade),
                   ig.supervisor_grade, ig.io_grade, ig.total_grade
            FROM internships i
            JOIN interns inr ON i.intern_id = inr.intern_id
            JOIN schoolusers su ON inr.schooluser_id = su.schooluser_id
            JOIN users u ON su.user_id = u.user_id
            LEFT JOIN assessmentgrades ag ON ag.internship_id = i.internship_id
            LEFT JOIN internshipgrades ig ON ig.internship_id = i.internship_id
            GROUP BY i.internship_id
            ORDER BY i.internship_year DESC, u.user_last_name
        ");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) $lines[] = $row;
        if ($type === 'IATAR') { $lines[] = []; }
    }

    if ($type === 'ISOPR' || $type === 'All') {
        $lines[] = ['Intern Student Outcomes Performance Report'];
        $lines[] = ['Program', 'Student Outcome', 'Assessment Count', 'Avg Grade'];
        $stmt = $q("
            SELECT p.program_name, soc.so_content_text,
                   COUNT(DISTINCT ag.assessment_grade_id), AVG(ag.assessment_grade)
            FROM studentoutcomes so
            JOIN programs p ON so.program_id = p.program_id
            JOIN studentoutcomescontents soc ON soc.so_id = so.so_id
            LEFT JOIN courseoutcomesstudentoutcomes coso ON coso.so_content_id = soc.so_content_id
            LEFT JOIN courseoutcomesassessments coa ON coa.co_content_id = coso.co_content_id
            LEFT JOIN assessmentgrades ag ON ag.assessment_content_id = coa.assessment_content_id
            GROUP BY soc.so_content_id
            ORDER BY p.program_name, soc.so_content_id
        ");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) $lines[] = $row;
        if ($type === 'ISOPR') { $lines[] = []; }
    }

    if ($type === 'PDR' || $type === 'All') {
        $lines[] = ['Past Data Report'];
        $lines[] = ['Report Title', 'Type', 'Year', 'Date Created', 'Remarks'];
        $stmt = $q("
            SELECT report_title, report_filename, report_year, report_date_created, report_remarks_text
            FROM reports
            WHERE report_is_archived = 1
            ORDER BY report_date_created DESC
        ");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) $lines[] = $row;
    }

    if ($type === 'Other' || (empty($lines) && $type !== 'All')) {
        $lines[] = ['Custom Report'];
        $lines[] = ['Generated', date('Y-m-d H:i:s')];
        $lines[] = ['Note', 'This report has no predefined data source. Use it as a placeholder for ad hoc needs.'];
    }

    $out = fopen('php://temp', 'r+');
    foreach ($lines as $line) fputcsv($out, $line);
    rewind($out);
    $csv = stream_get_contents($out);
    fclose($out);
    return $csv;
}
