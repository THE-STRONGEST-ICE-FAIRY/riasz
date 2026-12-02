<?php
require __DIR__ . '/../../utilities/database/database.php';
require_once __DIR__ . '/../../utilities/mapping_governance.php';

header('Content-Type: application/json; charset=utf-8');
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
session_start();

$sessionRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if (!in_array($sessionRole, ['officer', 'internship officer'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'You must be signed in as an internship officer.']);
    exit;
}

function respond($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

function roleMap($role)
{
    $roles = [
        'student' => 'intern',
        'industry' => 'supervisor',
        'exec' => 'executive',
        'prog' => 'program',
        'officer' => 'officer',
    ];
    return isset($roles[$role]) ? $roles[$role] : null;
}

function generateSchooluserGivenId($role)
{
    $prefix = $role === 'intern' ? 'STU-' : 'IO-';
    return $prefix . strtoupper(bin2hex(random_bytes(8)));
}

function ensureCompany(PDO $db, $name, $address, $status, $businessHours, $logoPath, $selectedCompanyId = null)
{
    if ($selectedCompanyId !== null) {
        $stmt = $db->prepare('SELECT company_id FROM companies WHERE company_id = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$selectedCompanyId]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            return null;
        }

        $stmt = $db->prepare("
            UPDATE companies
            SET company_address = COALESCE(NULLIF(TRIM(company_address), ''), NULLIF(?, '')),
                company_business_hours = COALESCE(NULLIF(TRIM(company_business_hours), ''), NULLIF(?, '')),
                company_logo_path = COALESCE(NULLIF(TRIM(company_logo_path), ''), NULLIF(?, ''))
            WHERE company_id = ?
        ");
        $stmt->execute([$address, $businessHours, $logoPath, $id]);
        return (int)$id;
    }

    $name = trim((string)$name);
    if ($name === '') {
        return null;
    }

    $stmt = $db->prepare("
        SELECT company_id
        FROM companies
        WHERE LOWER(TRIM(company_name)) = LOWER(TRIM(?))
          AND COALESCE(NULLIF(TRIM(company_address), ''), '') = COALESCE(NULLIF(TRIM(?), ''), '')
          AND COALESCE(NULLIF(TRIM(company_business_hours), ''), '') = COALESCE(NULLIF(TRIM(?), ''), '')
          AND COALESCE(NULLIF(TRIM(company_logo_path), ''), '') = COALESCE(NULLIF(TRIM(?), ''), '')
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->execute([$name, $address, $businessHours, $logoPath]);
    $existingCompanyId = $stmt->fetchColumn();
    if ($existingCompanyId !== false) {
        $stmt = $db->prepare("
            UPDATE companies
            SET company_logo_path = COALESCE(NULLIF(TRIM(company_logo_path), ''), NULLIF(?, ''))
            WHERE company_id = ?
        ");
        $stmt->execute([$logoPath, $existingCompanyId]);
        return (int)$existingCompanyId;
    }

    $stmt = $db->prepare('
        INSERT INTO companies (company_name, company_address, company_business_hours, company_logo_path, partnership_status)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $name,
        $address !== '' ? $address : null,
        $businessHours !== '' ? $businessHours : null,
        $logoPath !== '' ? $logoPath : null,
        $status !== '' ? $status : null,
    ]);
    return (int)$db->lastInsertId();
}

function ensureDepartment(PDO $db, $name, $companyId)
{
    $name = trim((string)$name);
    if ($name === '') {
        return null;
    }

    if ($companyId === null) {
        $stmt = $db->prepare('SELECT department_id FROM departments WHERE LOWER(department_name) = LOWER(?) AND company_id IS NULL LIMIT 1');
        $stmt->execute([$name]);
    } else {
        $stmt = $db->prepare('SELECT department_id FROM departments WHERE LOWER(department_name) = LOWER(?) AND company_id = ? LIMIT 1');
        $stmt->execute([$name, $companyId]);
    }

    $id = $stmt->fetchColumn();
    if ($id !== false) {
        return (int)$id;
    }

    $stmt = $db->prepare('INSERT INTO departments (department_name, company_id) VALUES (?, ?)');
    $stmt->execute([$name, $companyId]);
    return (int)$db->lastInsertId();
}

function uploadedLogoPath()
{
    if (!isset($_FILES['logo']) || $_FILES['logo']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The company logo upload failed.');
    }
    if ($_FILES['logo']['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Company logos must be 5 MB or smaller.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['logo']['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Company logos must be JPEG, PNG, GIF, or WebP images.');
    }

    $directory = __DIR__ . '/../../uploads/companylogos';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create the company logo directory.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($_FILES['logo']['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Could not save the company logo.');
    }
    return 'uploads/companylogos/' . $filename;
}

function saveRoleAssociation(PDO $db, $role, $userId, $schooluserId, array $input, $existingIoId = null, $logoPath = null)
{
    $companyName = trim($input['company_name']);
    $detail = trim($input['role_detail']);
    $companyStatus = trim($input['company_status']);

    if ($role === 'intern') {
        $stmt = $db->prepare('SELECT intern_id FROM interns WHERE schooluser_id = ? LIMIT 1');
        $stmt->execute([$schooluserId]);
        $internId = $stmt->fetchColumn();
        if ($internId === false) {
            $stmt = $db->prepare('INSERT INTO interns (schooluser_id, program_id) VALUES (?, ?)');
            $stmt->execute([$schooluserId, $input['program_id']]);
        } else {
            $stmt = $db->prepare('UPDATE interns SET program_id = ? WHERE intern_id = ?');
            $stmt->execute([$input['program_id'], $internId]);
        }
    } elseif ($role === 'supervisor') {
        $companyId = ensureCompany(
            $db,
            $companyName,
            trim($input['business_address']),
            $companyStatus,
            $input['business_hours'],
            $logoPath,
            $input['company_id'] > 0 ? $input['company_id'] : null
        );
        if ($companyId === null) {
            throw new DomainException('The selected company is no longer available.');
        }
        $departmentId = ensureDepartment($db, $detail, $companyId);
        $stmt = $db->prepare('SELECT supervisor_id FROM supervisors WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $supervisorId = $stmt->fetchColumn();
        if ($supervisorId === false) {
            $stmt = $db->prepare('INSERT INTO supervisors (user_id, supervisor_jobrole, department_id) VALUES (?, ?, ?)');
            $stmt->execute([$userId, 'Industry Partner', $departmentId]);
        } else {
            $stmt = $db->prepare('UPDATE supervisors SET department_id = ? WHERE supervisor_id = ?');
            $stmt->execute([$departmentId, $supervisorId]);
        }
    } elseif ($role === 'executive') {
        $stmt = $db->prepare('SELECT exd_id FROM executivedirectors WHERE schooluser_id = ? LIMIT 1');
        $stmt->execute([$schooluserId]);
        $directorId = $stmt->fetchColumn();
        if ($directorId === false) {
            $stmt = $db->prepare('INSERT INTO executivedirectors (schooluser_id, school_id) VALUES (?, ?)');
            $stmt->execute([$schooluserId, $input['school_id']]);
        } else {
            $stmt = $db->prepare('UPDATE executivedirectors SET school_id = ? WHERE exd_id = ?');
            $stmt->execute([$input['school_id'], $directorId]);
        }
    } elseif ($role === 'program') {
        $stmt = $db->prepare('SELECT pd_id FROM programdirectors WHERE schooluser_id = ? LIMIT 1');
        $stmt->execute([$schooluserId]);
        $directorId = $stmt->fetchColumn();
        if ($directorId === false) {
            $stmt = $db->prepare('INSERT INTO programdirectors (schooluser_id, program_id) VALUES (?, ?)');
            $stmt->execute([$schooluserId, $input['program_id']]);
        } else {
            $stmt = $db->prepare('UPDATE programdirectors SET program_id = ? WHERE pd_id = ?');
            $stmt->execute([$input['program_id'], $directorId]);
        }
    } elseif ($role === 'officer') {
        if ($existingIoId === null) {
            $stmt = $db->prepare('INSERT INTO internshipofficers () VALUES ()');
            $stmt->execute();
            return (int)$db->lastInsertId();
        }
    }

    return $existingIoId;
}

function saveDetails(PDO $db, $userId, $roleDetail, $companyName, $schoolName, $directoryStatus, $companyStatus, $address, $hours, $logoPath, $ioId)
{
    $stmt = $db->prepare("
        INSERT INTO io_user_details
            (user_id, role_detail, company_name, school_name, directory_status, company_status, business_address, business_hours, logo_path, io_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            role_detail = VALUES(role_detail),
            company_name = VALUES(company_name),
            school_name = VALUES(school_name),
            directory_status = VALUES(directory_status),
            company_status = VALUES(company_status),
            business_address = VALUES(business_address),
            business_hours = VALUES(business_hours),
            logo_path = VALUES(logo_path),
            io_id = VALUES(io_id)
    ");
    $stmt->execute([
        $userId,
        $roleDetail !== '' ? $roleDetail : null,
        $companyName !== '' ? $companyName : null,
        $schoolName !== '' ? $schoolName : null,
        $directoryStatus !== '' ? $directoryStatus : null,
        $companyStatus !== '' ? $companyStatus : null,
        $address !== '' ? $address : null,
        $hours !== '' ? $hours : null,
        $logoPath,
        $ioId,
    ]);
}

function normalizeBusinessHours($value, $unknown = false)
{
    $value = trim((string)$value);
    if ($value === '' || $value[0] !== '{') {
        return false;
    }

    $schedule = json_decode($value, true);
    if (!is_array($schedule) || json_last_error() !== JSON_ERROR_NONE) {
        return false;
    }
    if ($unknown) {
        return count($schedule) === 0 ? 'Schedule unknown' : false;
    }

    $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    $formattedDays = [];
    foreach ($schedule as $day => $times) {
        if (!in_array($day, $days, true) || !is_array($times)
            || !isset($times['start'], $times['end'])
            || !is_string($times['start']) || !is_string($times['end'])
            || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $times['start'])
            || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $times['end'])
            || $times['start'] === $times['end']) {
            return false;
        }
    }

    foreach ($days as $day) {
        if (!isset($schedule[$day])) {
            continue;
        }
        $formattedTimes = [];
        foreach ([$schedule[$day]['start'], $schedule[$day]['end']] as $time) {
            $date = DateTime::createFromFormat('!H:i', $time);
            if (!$date) {
                return false;
            }
            $formattedTimes[] = $date->format('g:i A');
        }
        $formattedDays[] = $day . ': ' . $formattedTimes[0] . '-' . $formattedTimes[1];
    }

    $formattedSchedule = implode('; ', $formattedDays);
    return strlen($formattedSchedule) <= 255 ? $formattedSchedule : false;
}

function readInput()
{
    $name = trim($_POST['name'] ?? '');
    $nameParts = preg_split('/\s+/', $name, 2);
    $roleKey = $_POST['role'] ?? '';
    $role = roleMap($roleKey);
    $email = trim($_POST['email'] ?? '');
    $companyName = trim($_POST['company_name'] ?? '');
    $companyIdInput = trim((string)($_POST['company_id'] ?? ''));
    $businessHours = $role === 'supervisor' ? ($_POST['business_hours'] ?? '{}') : '';
    $businessHoursUnknownInput = $_POST['business_hours_unknown'] ?? '0';
    $businessHoursUnknown = $businessHoursUnknownInput === '1';
    $schoolId = (int)($_POST['school_id'] ?? 0);
    $programId = (int)($_POST['program_id'] ?? 0);
    $roleDetail = trim($_POST['role_detail'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $partnerStatus = trim($_POST['company_status'] ?? '');
    if ($role === 'supervisor' && $partnerStatus === '') {
        $partnerStatus = $status;
    }

    if ($role === null) {
        respond(['error' => 'Please select a valid user role.'], 400);
    }
    if ($role === 'supervisor' && $companyIdInput !== ''
        && (!ctype_digit($companyIdInput) || (int)$companyIdInput <= 0)) {
        respond(['error' => 'Select a valid existing company.'], 400);
    }
    $companyId = $role === 'supervisor' && $companyIdInput !== '' ? (int)$companyIdInput : 0;
    if ($role === 'supervisor' && $companyId === 0 && $companyName === '') {
        respond(['error' => 'Select an existing company or enter a new company name.'], 400);
    }
    if ($name === '' || $email === '') {
        respond(['error' => 'Name and email are required.'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respond(['error' => 'Enter a valid email address.'], 400);
    }
    if ($role === 'intern' && $status !== '' && !in_array($status, ['Active', 'Waiting', 'Undeployed'], true)) {
        respond(['error' => 'Select a valid student status.'], 400);
    }
    if ($role === 'supervisor' && $partnerStatus !== '' && !in_array($partnerStatus, ['New Partner', 'Active Partner', 'Inactive Partner'], true)) {
        respond(['error' => 'Select a valid partner status.'], 400);
    }
    if ($role === 'supervisor') {
        if (!in_array($businessHoursUnknownInput, ['0', '1'], true)) {
            respond(['error' => 'The schedule-unknown selection is invalid.'], 400);
        }
        $businessHours = normalizeBusinessHours($businessHours, $businessHoursUnknown);
        if ($businessHours === false) {
            respond([
                'error' => 'Choose an opening and closing time for each open day. Opening and closing times must differ.',
            ], 400);
        }
    }
    if ($role === 'executive' && $schoolId <= 0) {
        respond(['error' => 'Select a school for the executive director.'], 400);
    }
    if (in_array($role, ['intern', 'program'], true) && ($schoolId <= 0 || $programId <= 0)) {
        respond(['error' => 'Select a school and program.'], 400);
    }

    return [
        'role_key' => $roleKey,
        'role' => $role,
        'first_name' => $nameParts[0],
        'last_name' => isset($nameParts[1]) ? $nameParts[1] : '',
        'email' => $email,
        'company_name' => $companyName,
        'company_id' => $companyId,
        'school_name' => '',
        'school_id' => $schoolId,
        'program_id' => $programId,
        'role_detail' => $roleDetail,
        'status' => $status,
        'company_status' => $partnerStatus,
        'business_address' => trim($_POST['business_address'] ?? ''),
        'business_hours' => $businessHours,
    ];
}

if (($_GET['action'] ?? '') === 'lookups' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $schools = $conn->query('SELECT school_id, school_name FROM schools ORDER BY school_name')->fetchAll(PDO::FETCH_ASSOC);
        $programs = $conn->query('SELECT program_id, program_name, school_id FROM programs ORDER BY program_name')->fetchAll(PDO::FETCH_ASSOC);
        $companies = $conn->query("
            SELECT company.company_id, company.company_name, company.company_address, company.company_business_hours, company.company_logo_path
            FROM companies company
            WHERE company.company_name IS NOT NULL
              AND TRIM(company.company_name) <> ''
              AND EXISTS (
                  SELECT 1
                  FROM departments department
                  JOIN supervisors supervisor ON supervisor.department_id = department.department_id
                  JOIN users partner ON partner.user_id = supervisor.user_id
                  LEFT JOIN io_user_details details ON details.user_id = partner.user_id
                  WHERE department.company_id = company.company_id
                    AND partner.user_role = 'supervisor'
                    AND COALESCE(partner.user_is_archived, 0) = 0
                    AND LOWER(COALESCE(NULLIF(TRIM(details.company_status), ''), NULLIF(TRIM(company.partnership_status), ''), ''))
                        <> 'inactive partner'
              )
            ORDER BY company.company_name, company.company_id
        ")->fetchAll(PDO::FETCH_ASSOC);
        $industryPartners = $conn->query("
            SELECT
                supervisor.supervisor_id,
                partner.user_id,
                partner.user_first_name,
                partner.user_last_name,
                partner.user_email,
                department.department_name,
                company.company_name,
                COALESCE(NULLIF(TRIM(details.company_status), ''), NULLIF(TRIM(company.partnership_status), '')) AS company_status
            FROM supervisors supervisor
            JOIN users partner ON partner.user_id = supervisor.user_id
            JOIN departments department ON department.department_id = supervisor.department_id
            JOIN companies company ON company.company_id = department.company_id
            LEFT JOIN io_user_details details ON details.user_id = partner.user_id
            WHERE partner.user_role = 'supervisor'
              AND COALESCE(partner.user_is_archived, 0) = 0
              AND LOWER(COALESCE(NULLIF(TRIM(details.company_status), ''), NULLIF(TRIM(company.partnership_status), ''), ''))
                    <> 'inactive partner'
            ORDER BY partner.user_last_name, partner.user_first_name, company.company_name
        ")->fetchAll(PDO::FETCH_ASSOC);
        respond([
            'schools' => $schools,
            'programs' => $programs,
            'companies' => $companies,
            'industry_partners' => $industryPartners,
        ]);
    } catch (Throwable $e) {
        error_log('[IO users] ' . $e->getMessage());
        respond(['error' => 'Could not load assignment options.'], 500);
    }
}

if (($_GET['action'] ?? '') === 'list' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $conn->query("
            SELECT
                u.user_id,
                u.user_first_name,
                u.user_last_name,
                u.user_email,
                u.user_role,
                su.schooluser_id,
                d.role_detail,
                d.company_name,
                d.school_name,
                d.directory_status,
                d.company_status,
                CASE
                    WHEN u.user_role = 'supervisor' THEN (
                        SELECT company.company_address
                        FROM supervisors supervisor
                        JOIN departments department ON department.department_id = supervisor.department_id
                        JOIN companies company ON company.company_id = department.company_id
                        WHERE supervisor.user_id = u.user_id
                        LIMIT 1
                    )
                    ELSE d.business_address
                END AS business_address,
                CASE
                    WHEN u.user_role = 'supervisor' THEN (
                        SELECT company.company_business_hours
                        FROM supervisors supervisor
                        JOIN departments department ON department.department_id = supervisor.department_id
                        JOIN companies company ON company.company_id = department.company_id
                        WHERE supervisor.user_id = u.user_id
                        LIMIT 1
                    )
                    ELSE d.business_hours
                END AS business_hours,
                CASE
                    WHEN u.user_role = 'supervisor' THEN (
                        SELECT company.company_logo_path
                        FROM supervisors supervisor
                        JOIN departments department ON department.department_id = supervisor.department_id
                        JOIN companies company ON company.company_id = department.company_id
                        WHERE supervisor.user_id = u.user_id
                        LIMIT 1
                    )
                    ELSE d.logo_path
                END AS logo_path,
                d.io_id,
                CASE
                    WHEN current_internship.internship_id IS NULL
                      OR current_internship.supervisor_id IS NULL
                      OR current_internship.internship_date_ended < CURRENT_DATE
                    THEN 1
                    ELSE 0
                END AS can_assign_placement,
                CASE
                    WHEN u.user_role = 'intern' THEN placement_company.company_name
                    ELSE COALESCE(d.company_name, (
                    SELECT c.company_name
                    FROM supervisors s
                    JOIN departments dept ON dept.department_id = s.department_id
                    JOIN companies c ON c.company_id = dept.company_id
                    WHERE s.user_id = u.user_id
                    LIMIT 1
                    ))
                END AS linked_company,
                (
                    SELECT company.company_id
                    FROM supervisors supervisor
                    JOIN departments department ON department.department_id = supervisor.department_id
                    JOIN companies company ON company.company_id = department.company_id
                    WHERE supervisor.user_id = u.user_id
                    LIMIT 1
                ) AS linked_company_id,
                COALESCE((
                    SELECT p.program_name
                    FROM interns i
                    JOIN schoolusers si ON si.schooluser_id = i.schooluser_id
                    LEFT JOIN programs p ON p.program_id = i.program_id
                    WHERE si.user_id = u.user_id
                    LIMIT 1
                ), (
                    SELECT p.program_name
                    FROM programdirectors pd
                    JOIN schoolusers sp ON sp.schooluser_id = pd.schooluser_id
                    JOIN programs p ON p.program_id = pd.program_id
                    WHERE sp.user_id = u.user_id
                    LIMIT 1
                ), d.role_detail, (
                    SELECT dept.department_name
                    FROM supervisors s
                    JOIN departments dept ON dept.department_id = s.department_id
                    WHERE s.user_id = u.user_id
                    LIMIT 1
                )) AS linked_detail,
                COALESCE((
                    SELECT sc.school_name
                    FROM executivedirectors ex
                    JOIN schoolusers se ON se.schooluser_id = ex.schooluser_id
                    JOIN schools sc ON sc.school_id = ex.school_id
                    WHERE se.user_id = u.user_id
                    LIMIT 1
                ), (
                    SELECT sc.school_name
                    FROM interns i
                    JOIN schoolusers si ON si.schooluser_id = i.schooluser_id
                    JOIN programs p ON p.program_id = i.program_id
                    JOIN schools sc ON sc.school_id = p.school_id
                    WHERE si.user_id = u.user_id
                    LIMIT 1
                ), (
                    SELECT sc.school_name
                    FROM programdirectors pd
                    JOIN schoolusers sp ON sp.schooluser_id = pd.schooluser_id
                    JOIN programs p ON p.program_id = pd.program_id
                    JOIN schools sc ON sc.school_id = p.school_id
                    WHERE sp.user_id = u.user_id
                    LIMIT 1
                ), d.school_name) AS linked_school,
                COALESCE((
                    SELECT ex.school_id
                    FROM executivedirectors ex
                    JOIN schoolusers se ON se.schooluser_id = ex.schooluser_id
                    WHERE se.user_id = u.user_id
                    LIMIT 1
                ), (
                    SELECT p.school_id
                    FROM interns i
                    JOIN schoolusers si ON si.schooluser_id = i.schooluser_id
                    JOIN programs p ON p.program_id = i.program_id
                    WHERE si.user_id = u.user_id
                    LIMIT 1
                ), (
                    SELECT p.school_id
                    FROM programdirectors pd
                    JOIN schoolusers sp ON sp.schooluser_id = pd.schooluser_id
                    JOIN programs p ON p.program_id = pd.program_id
                    WHERE sp.user_id = u.user_id
                    LIMIT 1
                )) AS linked_school_id,
                COALESCE((
                    SELECT i.program_id
                    FROM interns i
                    JOIN schoolusers si ON si.schooluser_id = i.schooluser_id
                    WHERE si.user_id = u.user_id
                    LIMIT 1
                ), (
                    SELECT pd.program_id
                    FROM programdirectors pd
                    JOIN schoolusers sp ON sp.schooluser_id = pd.schooluser_id
                    WHERE sp.user_id = u.user_id
                    LIMIT 1
                )) AS linked_program_id,
                COALESCE(d.directory_status, (
                    SELECT st.status_text
                    FROM interns i
                    JOIN schoolusers si ON si.schooluser_id = i.schooluser_id
                    JOIN internships ip ON ip.intern_id = i.intern_id
                    JOIN statuses st ON st.internship_id = ip.internship_id
                    WHERE si.user_id = u.user_id
                    ORDER BY st.status_date_created DESC
                    LIMIT 1
                )) AS linked_status,
                COALESCE(d.company_status, (
                    SELECT c.partnership_status
                    FROM supervisors s
                    JOIN departments dept ON dept.department_id = s.department_id
                    JOIN companies c ON c.company_id = dept.company_id
                    WHERE s.user_id = u.user_id
                    LIMIT 1
                )) AS linked_company_status
            FROM users u
            LEFT JOIN schoolusers su ON su.user_id = u.user_id
            LEFT JOIN io_user_details d ON d.user_id = u.user_id
            LEFT JOIN interns directory_intern ON directory_intern.schooluser_id = su.schooluser_id
            LEFT JOIN internships current_internship ON current_internship.internship_id = (
                SELECT ip2.internship_id
                FROM internships ip2
                WHERE ip2.intern_id = directory_intern.intern_id
                ORDER BY COALESCE(ip2.internship_year, 0) DESC,
                         ip2.internship_date_started DESC,
                         ip2.internship_id DESC
                LIMIT 1
            )
            LEFT JOIN supervisors placement_supervisor ON placement_supervisor.supervisor_id = current_internship.supervisor_id
            LEFT JOIN departments placement_department ON placement_department.department_id = placement_supervisor.department_id
            LEFT JOIN companies placement_company ON placement_company.company_id = placement_department.company_id
            WHERE COALESCE(u.user_is_archived, 0) = 0
              AND u.user_role IN ('intern', 'supervisor', 'executive', 'program', 'officer')
            ORDER BY u.user_last_name, u.user_first_name
        ");

        $users = [];
        $seenUsers = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (isset($seenUsers[$row['user_id']])) {
                continue;
            }
            $seenUsers[$row['user_id']] = true;
            $roleKeys = [
                'intern' => 'student',
                'supervisor' => 'industry',
                'executive' => 'exec',
                'program' => 'prog',
                'officer' => 'officer',
            ];
            $users[] = [
                'id' => (int)$row['user_id'],
                'name' => trim($row['user_first_name'] . ' ' . $row['user_last_name']),
                'email' => $row['user_email'],
                'role' => $row['user_role'],
                'role_key' => $roleKeys[$row['user_role']],
                'company_name' => $row['linked_company'] ?? '',
                'company_id' => $row['linked_company_id'] === null ? null : (int)$row['linked_company_id'],
                'profile_company_name' => $row['company_name'] ?? '',
                'school_name' => $row['linked_school'] ?? '',
                'role_detail' => $row['linked_detail'] ?? '',
                'school_id' => $row['linked_school_id'] === null ? null : (int)$row['linked_school_id'],
                'program_id' => $row['linked_program_id'] === null ? null : (int)$row['linked_program_id'],
                'status' => $row['linked_status'] ?? '',
                'company_status' => $row['linked_company_status'] ?? '',
                'business_address' => $row['business_address'] ?? '',
                'business_hours' => $row['business_hours'] ?? '',
                'logo_path' => $row['logo_path'] ?? '',
                'can_assign_placement' => (int)$row['can_assign_placement'] === 1,
                'intern_count' => $row['role_detail'] !== null
                    ? (string)$row['role_detail']
                    : ($row['io_id'] === null ? '' : (string)$conn->query(
                        'SELECT COUNT(DISTINCT intern_id) FROM internships WHERE io_id = ' . (int)$row['io_id']
                    )->fetchColumn()),
            ];
        }
        respond(['users' => $users]);
    } catch (Throwable $e) {
        error_log('[IO users] ' . $e->getMessage());
        respond(['error' => 'Could not load users from the database.'], 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['error' => 'Method not allowed.'], 405);
}

$action = $_POST['action'] ?? '';
if ($action === 'assign_placement') {
    $csrfToken = $_SESSION['csrf'] ?? '';
    $submittedCsrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || $csrfToken === ''
        || !is_string($submittedCsrfToken)
        || !hash_equals($csrfToken, $submittedCsrfToken)) {
        respond(['error' => 'Your session verification expired. Refresh the page and try again.'], 403);
    }

    $internUserId = (int)($_POST['intern_user_id'] ?? 0);
    $supervisorId = (int)($_POST['supervisor_id'] ?? 0);
    $startDate = trim((string)($_POST['start_date'] ?? ''));
    $jobRole = trim((string)($_POST['job_role'] ?? ''));
    $officerUserId = (int)($_SESSION['user_id'] ?? 0);

    if ($internUserId <= 0 || $supervisorId <= 0) {
        respond(['error' => 'Choose a student intern and an industry partner.'], 400);
    }
    if ($startDate !== '') {
        $parsedStartDate = DateTime::createFromFormat('!Y-m-d', $startDate);
        if (!$parsedStartDate || $parsedStartDate->format('Y-m-d') !== $startDate) {
            respond(['error' => 'Enter a valid placement start date.'], 400);
        }
    }
    if (strlen($jobRole) > 255) {
        respond(['error' => 'The job role must be 255 characters or fewer.'], 400);
    }

    try {
        $conn->beginTransaction();

        $officerStmt = $conn->prepare('
            SELECT io_id
            FROM io_user_details
            WHERE user_id = ? AND io_id IS NOT NULL
            LIMIT 1
            FOR UPDATE
        ');
        $officerStmt->execute([$officerUserId]);
        $ioId = $officerStmt->fetchColumn();
        if ($ioId === false) {
            $conn->rollBack();
            respond(['error' => 'Your officer account is not linked to an internship officer record.'], 409);
        }

        $internStmt = $conn->prepare("
            SELECT intern.intern_id, intern.program_id
            FROM users student
            JOIN schoolusers schooluser ON schooluser.user_id = student.user_id
            JOIN interns intern ON intern.schooluser_id = schooluser.schooluser_id
            WHERE student.user_id = ?
              AND student.user_role = 'intern'
              AND COALESCE(student.user_is_archived, 0) = 0
            LIMIT 1
            FOR UPDATE
        ");
        $internStmt->execute([$internUserId]);
        $intern = $internStmt->fetch(PDO::FETCH_ASSOC);
        if (!$intern) {
            $conn->rollBack();
            respond(['error' => 'The selected student intern is no longer active.'], 404);
        }
        $internId = (int)$intern['intern_id'];

        $partnerStmt = $conn->prepare("
            SELECT supervisor.supervisor_id
            FROM supervisors supervisor
            JOIN users partner ON partner.user_id = supervisor.user_id
            JOIN departments department ON department.department_id = supervisor.department_id
            JOIN companies company ON company.company_id = department.company_id
            LEFT JOIN io_user_details details ON details.user_id = partner.user_id
            WHERE supervisor.supervisor_id = ?
              AND partner.user_role = 'supervisor'
              AND COALESCE(partner.user_is_archived, 0) = 0
              AND LOWER(COALESCE(NULLIF(TRIM(details.company_status), ''), NULLIF(TRIM(company.partnership_status), ''), ''))
                    <> 'inactive partner'
            LIMIT 1
            FOR UPDATE
        ");
        $partnerStmt->execute([$supervisorId]);
        if ($partnerStmt->fetchColumn() === false) {
            $conn->rollBack();
            respond(['error' => 'The selected industry partner is no longer available.'], 404);
        }

        $latestStmt = $conn->prepare('
            SELECT
                internship_id,
                supervisor_id,
                (internship_date_ended IS NULL OR internship_date_ended >= CURRENT_DATE) AS is_current
            FROM internships
            WHERE intern_id = ?
            ORDER BY COALESCE(internship_year, 0) DESC,
                     internship_date_started DESC,
                     internship_id DESC
            LIMIT 1
            FOR UPDATE
        ');
        $latestStmt->execute([$internId]);
        $latestInternship = $latestStmt->fetch(PDO::FETCH_ASSOC);
        $hasCurrentInternship = $latestInternship && (bool)$latestInternship['is_current'];

        if ($hasCurrentInternship && $latestInternship['supervisor_id'] !== null) {
            $conn->rollBack();
            respond(['error' => 'This intern already has an industry partner assigned.'], 409);
        }

        if ($hasCurrentInternship) {
            $assignStmt = $conn->prepare('
                UPDATE internships
                SET supervisor_id = ?,
                    io_id = ?,
                    internship_year = COALESCE(internship_year, YEAR(CURRENT_DATE)),
                    internship_date_started = COALESCE(?, internship_date_started),
                    internship_job_role = COALESCE(?, internship_job_role)
                WHERE internship_id = ?
            ');
            $assignStmt->execute([
                $supervisorId,
                (int)$ioId,
                $startDate !== '' ? $startDate : null,
                $jobRole !== '' ? $jobRole : null,
                (int)$latestInternship['internship_id'],
            ]);
            $assignedInternshipId = (int)$latestInternship['internship_id'];
        } else {
            $assignStmt = $conn->prepare('
                INSERT INTO internships (
                    intern_id,
                    supervisor_id,
                    io_id,
                    internship_year,
                    internship_date_started,
                    internship_job_role
                ) VALUES (?, ?, ?, YEAR(CURRENT_DATE), ?, ?)
            ');
            $assignStmt->execute([
                (int)$internId,
                $supervisorId,
                (int)$ioId,
                $startDate !== '' ? $startDate : null,
                $jobRole !== '' ? $jobRole : null,
            ]);
            $assignedInternshipId = (int)$conn->lastInsertId();
        }

        $currentMappingVersion = mappingGovernanceCurrentVersion($conn, (int)$intern['program_id'], 'student', true);
        if ($currentMappingVersion) {
            $mappingAssignmentStmt = $conn->prepare("
                SELECT 1
                FROM internshipmappingversions
                WHERE internship_id = ?
                LIMIT 1
                FOR UPDATE
            ");
            $mappingAssignmentStmt->execute([$assignedInternshipId]);
            if ($mappingAssignmentStmt->fetchColumn() === false) {
                $insertMappingAssignment = $conn->prepare("
                    INSERT INTO internshipmappingversions
                        (internship_id, so_id, assigned_by_user_id, assigned_at)
                    VALUES (?, ?, ?, NOW())
                ");
                $insertMappingAssignment->execute([
                    $assignedInternshipId,
                    $currentMappingVersion['id'],
                    $officerUserId,
                ]);
            }
        }

        $conn->commit();
        respond(['success' => true, 'message' => 'Industry partner placement recorded.']);
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('[IO placement] ' . $e->getMessage());
        respond(['error' => 'Could not record this placement.'], 500);
    }
}

if ($action === 'archive') {
    $userId = (int)($_POST['user_id'] ?? 0);
    if ($userId <= 0) {
        respond(['error' => 'Invalid user.'], 400);
    }

    try {
        $stmt = $conn->prepare("
            UPDATE users SET user_is_archived = 1
            WHERE user_id = ?
              AND user_role IN ('intern', 'supervisor', 'executive', 'program', 'officer')
              AND COALESCE(user_is_archived, 0) = 0
        ");
        $stmt->execute([$userId]);
        if ($stmt->rowCount() === 0) {
            respond(['error' => 'User not found or already archived.'], 404);
        }
        respond(['success' => true, 'message' => 'User archived.']);
    } catch (Throwable $e) {
        error_log('[IO users] ' . $e->getMessage());
        respond(['error' => 'Could not archive this user.'], 500);
    }
}

if (!in_array($action, ['create', 'update'], true)) {
    respond(['error' => 'Unknown action.'], 400);
}

$input = readInput();
try {
    if ($input['role'] === 'supervisor' && $input['company_id'] > 0) {
        $stmt = $conn->prepare('SELECT company_name FROM companies WHERE company_id = ? LIMIT 1');
        $stmt->execute([$input['company_id']]);
        $companyName = $stmt->fetchColumn();
        if ($companyName === false) {
            respond(['error' => 'Select an existing company that is still available.'], 400);
        }
        $input['company_name'] = $companyName;
    } elseif ($input['role'] === 'executive') {
        $stmt = $conn->prepare('SELECT school_name FROM schools WHERE school_id = ?');
        $stmt->execute([$input['school_id']]);
        $schoolName = $stmt->fetchColumn();
        if ($schoolName === false) {
            respond(['error' => 'Select an existing school.'], 400);
        }
        $input['school_name'] = $schoolName;
    } elseif (in_array($input['role'], ['intern', 'program'], true)) {
        $stmt = $conn->prepare('
            SELECT p.program_name, s.school_name
            FROM programs p
            JOIN schools s ON s.school_id = p.school_id
            WHERE p.program_id = ? AND p.school_id = ?
            LIMIT 1
        ');
        $stmt->execute([$input['program_id'], $input['school_id']]);
        $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$assignment) {
            respond(['error' => 'Select a program that belongs to the chosen school.'], 400);
        }
        $input['school_name'] = $assignment['school_name'];
        $input['role_detail'] = $assignment['program_name'];
    }
} catch (Throwable $e) {
    error_log('[IO users] ' . $e->getMessage());
    respond(['error' => 'Could not validate this school and program assignment.'], 500);
}
$userId = (int)($_POST['user_id'] ?? 0);
if ($action === 'update' && $userId <= 0) {
    respond(['error' => 'Invalid user.'], 400);
}

$logoPath = null;
$newLogoAbsolutePath = null;
try {
    $logoPath = uploadedLogoPath();
    if ($logoPath !== null) {
        $newLogoAbsolutePath = __DIR__ . '/../../' . str_replace('/', DIRECTORY_SEPARATOR, $logoPath);
    }

    $conn->beginTransaction();
    $schooluserId = null;
    $ioId = null;

    if ($action === 'create') {
        $givenId = generateSchooluserGivenId($input['role']);
        $stmt = $conn->prepare('INSERT INTO users (user_first_name, user_last_name, user_email, user_role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$input['first_name'], $input['last_name'], $input['email'], $input['role']]);
        $userId = (int)$conn->lastInsertId();

        $stmt = $conn->prepare('INSERT INTO schoolusers (user_id, schooluser_given_id, schooluser_password) VALUES (?, ?, NULL)');
        $stmt->execute([$userId, $givenId]);
        $schooluserId = (int)$conn->lastInsertId();
    } else {
        $stmt = $conn->prepare('SELECT user_role FROM users WHERE user_id = ? AND COALESCE(user_is_archived, 0) = 0 FOR UPDATE');
        $stmt->execute([$userId]);
        $currentRole = $stmt->fetchColumn();
        if ($currentRole === false) {
            $conn->rollBack();
            if ($newLogoAbsolutePath !== null && is_file($newLogoAbsolutePath)) {
                unlink($newLogoAbsolutePath);
            }
            respond(['error' => 'User not found.'], 404);
        }
        if ($currentRole !== $input['role']) {
            $conn->rollBack();
            if ($newLogoAbsolutePath !== null && is_file($newLogoAbsolutePath)) {
                unlink($newLogoAbsolutePath);
            }
            respond(['error' => 'A user role cannot be changed while editing.'], 400);
        }

        $stmt = $conn->prepare('UPDATE users SET user_first_name = ?, user_last_name = ?, user_email = ? WHERE user_id = ?');
        $stmt->execute([$input['first_name'], $input['last_name'], $input['email'], $userId]);
        $stmt = $conn->prepare('SELECT schooluser_id FROM schoolusers WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $schooluserId = $stmt->fetchColumn();
        if ($schooluserId === false) {
            $givenId = generateSchooluserGivenId($input['role']);
            $stmt = $conn->prepare('INSERT INTO schoolusers (user_id, schooluser_given_id, schooluser_password) VALUES (?, ?, NULL)');
            $stmt->execute([$userId, $givenId]);
            $schooluserId = $conn->lastInsertId();
        }
        $schooluserId = (int)$schooluserId;
        $stmt = $conn->prepare('SELECT io_id, logo_path FROM io_user_details WHERE user_id = ?');
        $stmt->execute([$userId]);
        $details = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $ioId = isset($details['io_id']) && $details['io_id'] !== null ? (int)$details['io_id'] : null;
        if ($logoPath === null) {
            $logoPath = $details['logo_path'] ?? null;
        }
    }

    $ioId = saveRoleAssociation($conn, $input['role'], $userId, $schooluserId, $input, $ioId, $logoPath);
    if ($input['role'] === 'supervisor') {
        $companyLogoStmt = $conn->prepare("
            SELECT company.company_logo_path
            FROM supervisors supervisor
            JOIN departments department ON department.department_id = supervisor.department_id
            JOIN companies company ON company.company_id = department.company_id
            WHERE supervisor.user_id = ?
            LIMIT 1
        ");
        $companyLogoStmt->execute([$userId]);
        $companyLogoPath = $companyLogoStmt->fetchColumn();
        if ($newLogoAbsolutePath !== null && $logoPath !== $companyLogoPath && is_file($newLogoAbsolutePath)) {
            unlink($newLogoAbsolutePath);
            $newLogoAbsolutePath = null;
        }
        $logoPath = $companyLogoPath === false ? null : $companyLogoPath;
    }

    saveDetails(
        $conn,
        $userId,
        $input['role_detail'],
        $input['company_name'],
        $input['school_name'],
        $input['role'] === 'intern' ? $input['status'] : '',
        $input['role'] === 'supervisor' ? $input['company_status'] : '',
        $input['business_address'],
        $input['business_hours'],
        $logoPath,
        $ioId
    );
    $conn->commit();
    respond(['success' => true, 'message' => $action === 'create' ? 'User added.' : 'User updated.']);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    if ($newLogoAbsolutePath !== null && is_file($newLogoAbsolutePath)) {
        unlink($newLogoAbsolutePath);
    }
    if ($e instanceof PDOException && $e->getCode() === '23000') {
        respond(['error' => 'That email or account identifier is already in use.'], 409);
    }
    if ($e instanceof DomainException) {
        respond(['error' => $e->getMessage()], 409);
    }
    error_log('[IO users] ' . $e->getMessage());
    respond(['error' => $e instanceof RuntimeException ? $e->getMessage() : 'Could not save this user.'], 500);
}
