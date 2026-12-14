<?php
require __DIR__ . '/require_admin.php';
header('Cache-Control: no-store');
$adminId = (int)$ADMIN['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';
function sys_json($data, int $code=200): void { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
function sys_fail(string $message, int $code=400): void { sys_json(['status'=>'error','message'=>$message], $code); }
function sys_log(PDO $conn, int $adminId, string $type, array $detail=[]): void { admin_log($conn,$adminId,'admin:'.$type,$detail); }
try {
 if ($action === 'backup') {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST required'); }
  $db = (string)$conn->query('SELECT DATABASE()')->fetchColumn();
  $tables = $conn->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
  $out = "-- RIAS database backup\n-- Database: `".str_replace('`','',$db)."`\n-- Generated: ".date('Y-m-d H:i:s')."\nSET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n";
  foreach ($tables as $row) {
   $table=$row[0]; $safe='`'.str_replace('`','``',$table).'`';
   $create=$conn->query("SHOW CREATE TABLE $safe")->fetch(PDO::FETCH_NUM);
   $out .= "DROP TABLE IF EXISTS $safe;\n".$create[1].";\n\n";
   $stmt=$conn->query("SELECT * FROM $safe");
   while ($r=$stmt->fetch(PDO::FETCH_ASSOC)) {
    $cols=array_map(fn($c)=>'`'.str_replace('`','``',$c).'`',array_keys($r));
    $vals=array_map(fn($v)=>$v===null?'NULL':$conn->quote((string)$v),array_values($r));
    $out .= "INSERT INTO $safe (".implode(',',$cols).") VALUES (".implode(',',$vals).");\n";
   }
   $out .= "\n";
  }
  $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
  sys_log($conn,$adminId,'database_backup',['database'=>$db,'tables'=>count($tables)]);
  header('Content-Type: application/sql; charset=utf-8'); header('Content-Disposition: attachment; filename="riasz-backup-'.date('Ymd-His').'.sql"'); header('Content-Length: '.strlen($out)); echo $out; exit;
 }
 if ($action === 'overview') {
  $tables=$conn->query("SELECT TABLE_NAME AS table_name, TABLE_ROWS AS row_count, DATA_LENGTH + INDEX_LENGTH AS size_bytes FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_ASSOC);
  $totalRows=0;$totalBytes=0;foreach($tables as &$t){$t['row_count']=(int)$t['row_count'];$t['size_bytes']=(int)$t['size_bytes'];$totalRows+=$t['row_count'];$totalBytes+=$t['size_bytes'];} unset($t);
  sys_json(['status'=>'success','tables'=>$tables,'table_count'=>count($tables),'row_count'=>$totalRows,'size_bytes'=>$totalBytes]);
 }
 if ($action === 'dashboard') {
  $scalar=fn($sql)=>(int)$conn->query($sql)->fetchColumn();
  $users=$scalar('SELECT COUNT(*) FROM users WHERE user_is_archived=0');
  $interns=$scalar('SELECT COUNT(*) FROM interns');
  $activeInternships=$scalar('SELECT COUNT(*) FROM internships WHERE internship_date_ended IS NULL OR internship_date_ended >= CURDATE()');
  $schools=$scalar('SELECT COUNT(*) FROM schools'); $programs=$scalar('SELECT COUNT(*) FROM programs');
  $archived=$scalar('SELECT COUNT(*) FROM users WHERE user_is_archived=1');
  $roles=$conn->query("SELECT COALESCE(NULLIF(user_role,''),'Unassigned') role, COUNT(*) total FROM users WHERE user_is_archived=0 GROUP BY user_role ORDER BY total DESC")->fetchAll(PDO::FETCH_ASSOC);
  $recent=$conn->query('SELECT user_id,user_first_name,user_last_name,user_email,user_role,user_date_created FROM users ORDER BY user_date_created DESC LIMIT 8')->fetchAll(PDO::FETCH_ASSOC);
  $logs=$conn->query("SELECT l.userlog_id,l.userlog_type,l.userlog_timestamp,l.userlog_ip_address,u.user_first_name,u.user_last_name FROM userlogs l LEFT JOIN users u ON u.user_id=l.user_id ORDER BY l.userlog_timestamp DESC,l.userlog_id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
  sys_json(['status'=>'success','stats'=>compact('users','interns','activeInternships','schools','programs','archived'),'roles'=>$roles,'recent_users'=>$recent,'recent_logs'=>$logs]);
 }
 if ($action === 'logs') {
  $q=trim($_GET['q']??'');$type=trim($_GET['type']??'');$page=max(1,(int)($_GET['page']??1));$limit=25;$where=[];$args=[];
  if($q!==''){$where[]="(l.userlog_type LIKE ? OR l.userlog_ip_address LIKE ? OR l.userlog_device_info LIKE ? OR u.user_first_name LIKE ? OR u.user_last_name LIKE ? OR u.user_email LIKE ?)";for($i=0;$i<6;$i++)$args[]='%'.$q.'%';}
  if($type!==''){$where[]='l.userlog_type LIKE ?';$args[]='%'.$type.'%';}
  $w=$where?' WHERE '.implode(' AND ',$where):'';$count=$conn->prepare("SELECT COUNT(*) FROM userlogs l LEFT JOIN users u ON u.user_id=l.user_id$w");$count->execute($args);$total=(int)$count->fetchColumn();
  $stmt=$conn->prepare("SELECT l.userlog_id,l.user_id,l.userlog_type,l.userlog_timestamp,l.userlog_ip_address,l.userlog_device_info,u.user_first_name,u.user_last_name,u.user_email FROM userlogs l LEFT JOIN users u ON u.user_id=l.user_id$w ORDER BY l.userlog_timestamp DESC,l.userlog_id DESC LIMIT $limit OFFSET ".(($page-1)*$limit));$stmt->execute($args);
  sys_json(['status'=>'success','rows'=>$stmt->fetchAll(PDO::FETCH_ASSOC),'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/$limit))]);
 }
 if ($action === 'health') {
  $checks=[];
  $checks[]=['key'=>'schools_without_executive','label'=>'Schools without an executive director','rows'=>$conn->query('SELECT s.school_id id,s.school_name label FROM schools s LEFT JOIN executivedirectors e ON e.school_id=s.school_id WHERE e.exd_id IS NULL ORDER BY s.school_name')->fetchAll(PDO::FETCH_ASSOC)];
  $checks[]=['key'=>'programs_without_director','label'=>'Programs without a program director','rows'=>$conn->query('SELECT p.program_id id,p.program_name label FROM programs p LEFT JOIN programdirectors d ON d.program_id=p.program_id WHERE d.pd_id IS NULL ORDER BY p.program_name')->fetchAll(PDO::FETCH_ASSOC)];
  $checks[]=['key'=>'users_without_role_row','label'=>'Users missing their role-specific record','rows'=>$conn->query("SELECT u.user_id id, CONCAT(u.user_first_name,' ',u.user_last_name,' (',u.user_role,')') label FROM users u LEFT JOIN schoolusers su ON su.user_id=u.user_id LEFT JOIN interns i ON i.schooluser_id=su.schooluser_id LEFT JOIN executivedirectors e ON e.schooluser_id=su.schooluser_id LEFT JOIN programdirectors p ON p.schooluser_id=su.schooluser_id LEFT JOIN internshipofficers io ON io.io_id=u.user_id LEFT JOIN supervisors sp ON sp.user_id=u.user_id WHERE u.user_is_archived=0 AND ((u.user_role='intern' AND i.intern_id IS NULL) OR (u.user_role='executive' AND e.exd_id IS NULL) OR (u.user_role='program' AND p.pd_id IS NULL) OR (u.user_role='officer' AND io.io_id IS NULL) OR (u.user_role='supervisor' AND sp.supervisor_id IS NULL) OR (u.user_role NOT IN ('admin','intern','executive','program','officer','supervisor'))) ORDER BY u.user_id")->fetchAll(PDO::FETCH_ASSOC)];
  $checks[]=['key'=>'duplicate_given_ids','label'=>'Duplicate given IDs','rows'=>$conn->query('SELECT MIN(su.schooluser_id) id, CONCAT(MIN(su.schooluser_given_id)," (",COUNT(*)," accounts)") label FROM schoolusers su WHERE su.schooluser_given_id IS NOT NULL AND su.schooluser_given_id <> "" GROUP BY LOWER(su.schooluser_given_id) HAVING COUNT(*)>1 ORDER BY su.schooluser_given_id')->fetchAll(PDO::FETCH_ASSOC)];
  $checks[]=['key'=>'interns_without_internship','label'=>'Interns without an internship record','rows'=>$conn->query('SELECT i.intern_id id, CONCAT(COALESCE(u.user_first_name,"")," ",COALESCE(u.user_last_name,"")," (Intern #",i.intern_id,")") label FROM interns i LEFT JOIN internships x ON x.intern_id=i.intern_id LEFT JOIN schoolusers su ON su.schooluser_id=i.schooluser_id LEFT JOIN users u ON u.user_id=su.user_id WHERE x.internship_id IS NULL ORDER BY i.intern_id')->fetchAll(PDO::FETCH_ASSOC)];
  foreach($checks as &$c)$c['count']=count($c['rows']);unset($c);sys_json(['status'=>'success','checks'=>$checks]);
 }
 if ($action === 'cleanup_preview' || $action === 'cleanup_run') {
  if($_SERVER['REQUEST_METHOD']!=='POST')sys_fail('POST required',405);
  $counts=[
   'passwordresets'=>(int)$conn->query('SELECT COUNT(*) FROM passwordresets WHERE passreset_is_used=1 OR (passreset_date_expiry IS NOT NULL AND passreset_date_expiry < NOW())')->fetchColumn(),
   'onetimepasswords'=>(int)$conn->query('SELECT COUNT(*) FROM onetimepasswords WHERE otp_date_expiry IS NOT NULL AND otp_date_expiry < NOW()')->fetchColumn(),
   'ratelimits'=>(int)$conn->query('SELECT COUNT(*) FROM ratelimits WHERE rl_created < DATE_SUB(NOW(), INTERVAL 30 DAY)')->fetchColumn()
  ];
  if($action==='cleanup_preview')sys_json(['status'=>'success','counts'=>$counts,'total'=>array_sum($counts)]);
  $conn->beginTransaction();$conn->exec('DELETE FROM passwordresets WHERE passreset_is_used=1 OR (passreset_date_expiry IS NOT NULL AND passreset_date_expiry < NOW())');$conn->exec('DELETE FROM onetimepasswords WHERE otp_date_expiry IS NOT NULL AND otp_date_expiry < NOW()');$conn->exec('DELETE FROM ratelimits WHERE rl_created < DATE_SUB(NOW(), INTERVAL 30 DAY)');$conn->commit();sys_log($conn,$adminId,'housekeeping_cleanup',$counts);sys_json(['status'=>'success','deleted'=>$counts,'total'=>array_sum($counts)]);
 }
 if ($action === 'revoke_resets' || $action === 'clear_ratelimits') {
  if($_SERVER['REQUEST_METHOD']!=='POST')sys_fail('POST required',405);
  if($action==='revoke_resets')$n=$conn->exec('DELETE FROM passwordresets WHERE passreset_is_used=0');else $n=$conn->exec('DELETE FROM ratelimits');
  sys_log($conn,$adminId,$action,['deleted'=>$n]);sys_json(['status'=>'success','deleted'=>$n]);
 }
 if ($action === 'table_rows') {
  // Read-only preview of one table (first 50 rows). The name must be an existing base table; secret-looking columns are masked.
  $table=(string)($_GET['table'] ?? $_POST['table'] ?? '');
  $known=$conn->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
  if (!in_array($table,$known,true)) sys_fail('Unknown table.',404);
  $colStmt=$conn->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION');
  $colStmt->execute([$table]);
  $columns=$colStmt->fetchAll(PDO::FETCH_COLUMN);
  $rows=$conn->query('SELECT * FROM `'.str_replace('`','``',$table).'` LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
  $secret='/password|passwd|token|secret|hash|otp_code/i';
  foreach($rows as &$row){ foreach($row as $col=>$val){
    if($val===null) continue;
    if(preg_match($secret,(string)$col)){ $row[$col]='••••••'; continue; }
    $val=(string)$val;
    if(!mb_check_encoding($val,'UTF-8')){ $row[$col]='[binary]'; continue; }
    $row[$col]=mb_strlen($val)>200 ? mb_substr($val,0,200).'…' : $val;
  } } unset($row);
  sys_json(['status'=>'success','table'=>$table,'columns'=>$columns,'rows'=>$rows,'limit'=>50]);
 }
 sys_fail('Unknown action.',404);
} catch(Throwable $e) { if($conn->inTransaction())$conn->rollBack();error_log('[RIAS admin_system] '.$e->getMessage());sys_fail('System request failed. Check the PHP error log for details.',500); }
