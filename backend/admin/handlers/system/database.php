<?php
require __DIR__ . '/../../require_admin.php';
header('Cache-Control: no-store');

$adminId = (int)$ADMIN['user_id'];
$action  = $_POST['action'] ?? $_GET['action'] ?? '';

function sys_json($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function sys_fail(string $message, int $code = 400): void {
    sys_json(['status' => 'error', 'message' => $message], $code);
}

try {

    if ($action === 'backup') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST required'); }

        $db     = (string)$conn->query('SELECT DATABASE()')->fetchColumn();
        $tables = $conn->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);

        $out  = "-- RIAS database backup\n-- Database: `" . str_replace('`', '', $db) . "`\n"
              . "-- Generated: " . date('Y-m-d H:i:s') . "\n"
              . "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n";

        foreach ($tables as $row) {
            $table = $row[0];
            $safe  = '`' . str_replace('`', '``', $table) . '`';
            $create = $conn->query("SHOW CREATE TABLE $safe")->fetch(PDO::FETCH_NUM);
            $out .= "DROP TABLE IF EXISTS $safe;\n" . $create[1] . ";\n\n";

            $stmt = $conn->query("SELECT * FROM $safe");
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $cols = array_map(fn($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($r));
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $conn->quote((string)$v), array_values($r));
                $out .= "INSERT INTO $safe (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
            }
            $out .= "\n";
        }
        $out .= "SET FOREIGN_KEY_CHECKS=1;\n";

        admin_log($conn, $adminId, 'admin:database_backup', ['database' => $db, 'tables' => count($tables)]);

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="riasz-backup-' . date('Ymd-His') . '.sql"');
        header('Content-Length: ' . strlen($out));
        echo $out;
        exit;
    }

    if ($action === 'overview') {
        $tables = $conn->query("SELECT TABLE_NAME AS table_name, TABLE_ROWS AS row_count, DATA_LENGTH + INDEX_LENGTH AS size_bytes FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
        $totalRows = 0; $totalBytes = 0;
        foreach ($tables as &$t) { $t['row_count'] = (int)$t['row_count']; $t['size_bytes'] = (int)$t['size_bytes']; $totalRows += $t['row_count']; $totalBytes += $t['size_bytes']; }
        unset($t);
        sys_json(['status' => 'success', 'tables' => $tables, 'table_count' => count($tables), 'row_count' => $totalRows, 'size_bytes' => $totalBytes]);
    }

    if ($action === 'health') {
        // (copy the whole `health` block from admin_system.php, unchanged)
        $checks = [];
        $checks[]=['key'=>'schools_without_executive','label'=>'Schools without an executive director','rows'=>$conn->query('SELECT s.school_id id,s.school_name label FROM schools s LEFT JOIN executivedirectors e ON e.school_id=s.school_id WHERE e.exd_id IS NULL ORDER BY s.school_name')->fetchAll(PDO::FETCH_ASSOC)];
		$checks[]=['key'=>'programs_without_director','label'=>'Programs without a program director','rows'=>$conn->query('SELECT p.program_id id,p.program_name label FROM programs p LEFT JOIN programdirectors d ON d.program_id=p.program_id WHERE d.pd_id IS NULL ORDER BY p.program_name')->fetchAll(PDO::FETCH_ASSOC)];
		$checks[]=['key'=>'users_without_role_row','label'=>'Users missing their role-specific record','rows'=>$conn->query("SELECT u.user_id id, CONCAT(u.user_first_name,' ',u.user_last_name,' (',u.user_role,')') label FROM users u LEFT JOIN schoolusers su ON su.user_id=u.user_id LEFT JOIN interns i ON i.schooluser_id=su.schooluser_id LEFT JOIN executivedirectors e ON e.schooluser_id=su.schooluser_id LEFT JOIN programdirectors p ON p.schooluser_id=su.schooluser_id LEFT JOIN internshipofficers io ON io.io_id=u.user_id LEFT JOIN supervisors sp ON sp.user_id=u.user_id WHERE u.user_is_archived=0 AND ((u.user_role='intern' AND i.intern_id IS NULL) OR (u.user_role='executive' AND e.exd_id IS NULL) OR (u.user_role='program' AND p.pd_id IS NULL) OR (u.user_role='officer' AND io.io_id IS NULL) OR (u.user_role='supervisor' AND sp.supervisor_id IS NULL) OR (u.user_role NOT IN ('admin','intern','executive','program','officer','supervisor'))) ORDER BY u.user_id")->fetchAll(PDO::FETCH_ASSOC)];
		$checks[]=['key'=>'duplicate_given_ids','label'=>'Duplicate given IDs','rows'=>$conn->query('SELECT MIN(su.schooluser_id) id, CONCAT(MIN(su.schooluser_given_id)," (",COUNT(*)," accounts)") label FROM schoolusers su WHERE su.schooluser_given_id IS NOT NULL AND su.schooluser_given_id <> "" GROUP BY LOWER(su.schooluser_given_id) HAVING COUNT(*)>1 ORDER BY LOWER(su.schooluser_given_id)')->fetchAll(PDO::FETCH_ASSOC)];
		$checks[]=['key'=>'interns_without_internship','label'=>'Interns without an internship record','rows'=>$conn->query('SELECT i.intern_id id, CONCAT(COALESCE(u.user_first_name,"")," ",COALESCE(u.user_last_name,"")," (Intern #",i.intern_id,")") label FROM interns i LEFT JOIN internships x ON x.intern_id=i.intern_id LEFT JOIN schoolusers su ON su.schooluser_id=i.schooluser_id LEFT JOIN users u ON u.user_id=su.user_id WHERE x.internship_id IS NULL ORDER BY i.intern_id')->fetchAll(PDO::FETCH_ASSOC)];
        foreach ($checks as &$c) $c['count'] = count($c['rows']);
        unset($c);
        sys_json(['status' => 'success', 'checks' => $checks]);
    }

    sys_fail('Unknown action.', 404);
} catch (Throwable $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    error_log('[RIAS database] ' . $e->getMessage());
    sys_fail('Database request failed [' . $action . ']: ' . $e->getMessage(), 500);
}