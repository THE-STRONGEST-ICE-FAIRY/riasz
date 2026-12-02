<?php
session_start();

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../../utilities/database/database.php';
require_once __DIR__ . '/../../utilities/mapping_governance.php';
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function ipMappingRespond($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function ipMappingError($message, $status)
{
    ipMappingRespond(['status' => 'error', 'message' => $message], $status);
}

function ipMappingPositiveInt($value, $label)
{
    if (!is_int($value) && !is_string($value)) {
        ipMappingError('A valid ' . $label . ' is required.', 400);
    }
    $parsed = filter_var($value, FILTER_VALIDATE_INT);
    if ($parsed === false || $parsed <= 0) {
        ipMappingError('A valid ' . $label . ' is required.', 400);
    }
    return (int)$parsed;
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$sessionRole = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
if ($userId <= 0 || !in_array($sessionRole, ['supervisor', 'industry partner'], true)) {
    ipMappingError('Please sign in as an industry partner.', 403);
}

$roleStmt = $conn->prepare("
    SELECT supervisor.supervisor_id
    FROM supervisors supervisor
    JOIN users partner ON partner.user_id = supervisor.user_id
    LEFT JOIN departments department ON department.department_id = supervisor.department_id
    LEFT JOIN companies company ON company.company_id = department.company_id
    LEFT JOIN io_user_details details ON details.user_id = partner.user_id
    WHERE partner.user_id = ?
      AND partner.user_role = 'supervisor'
      AND COALESCE(partner.user_is_archived, 0) = 0
      AND LOWER(COALESCE(NULLIF(TRIM(details.company_status), ''), NULLIF(TRIM(company.partnership_status), ''), ''))
            <> 'inactive partner'
    LIMIT 1
");
$roleStmt->execute([$userId]);
$supervisorId = $roleStmt->fetchColumn();
if ($supervisorId === false) {
    ipMappingError('This account is not an active industry partner.', 403);
}
$supervisorId = (int)$supervisorId;

function ipMappingAssignedInternship(PDO $db, $supervisorId, $internshipId, $lock = false)
{
    $query = "
        SELECT ip.internship_id, ip.supervisor_id, ip.internship_date_ended,
               i.program_id, p.program_name
        FROM internships ip
        JOIN interns i ON i.intern_id = ip.intern_id
        JOIN programs p ON p.program_id = i.program_id
        WHERE ip.internship_id = ?
          AND ip.supervisor_id = ?
          AND (ip.internship_date_ended IS NULL OR ip.internship_date_ended >= CURRENT_DATE)
        LIMIT 1
    ";
    if ($lock) {
        $query .= ' FOR UPDATE';
    }
    $stmt = $db->prepare($query);
    $stmt->execute([(int)$internshipId, (int)$supervisorId]);
    $internship = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$internship) {
        ipMappingError('This internship is no longer assigned to you or has already ended.', 403);
    }
    return $internship;
}

function ipMappingCurrentVersions(PDO $db, $programId, $lock = false)
{
    $courseVersion = mappingGovernanceCurrentVersion($db, $programId, 'course', $lock);
    $studentVersion = mappingGovernanceCurrentVersion($db, $programId, 'student', $lock);
    if (!$courseVersion || !$studentVersion) {
        ipMappingError('This program does not have a current Course Outcome and Student Outcome mapping.', 409);
    }
    return [$courseVersion, $studentVersion];
}

function ipMappingInitialize(PDO $db, $supervisorId, $userId)
{
    $stmt = $db->prepare("
        SELECT ip.internship_id, ip.internship_year, ip.internship_date_started,
               p.program_id, p.program_name,
               intern_user.user_first_name, intern_user.user_last_name,
               co.co_id AS current_co_id, co.co_version_number AS current_co_version,
               so.so_id AS current_so_id, so.so_version_number AS current_so_version
        FROM internships ip
        JOIN interns i ON i.intern_id = ip.intern_id
        JOIN schoolusers intern_su ON intern_su.schooluser_id = i.schooluser_id
        JOIN users intern_user ON intern_user.user_id = intern_su.user_id
        JOIN programs p ON p.program_id = i.program_id
        LEFT JOIN courseoutcomes co ON co.co_id = (
            SELECT co2.co_id
            FROM courseoutcomes co2
            WHERE co2.program_id = p.program_id
              AND COALESCE(co2.co_is_archived, 0) = 0
            ORDER BY co2.co_version_number DESC, co2.co_id DESC
            LIMIT 1
        )
        LEFT JOIN studentoutcomes so ON so.so_id = (
            SELECT so2.so_id
            FROM studentoutcomes so2
            WHERE so2.program_id = p.program_id
              AND COALESCE(so2.so_is_archived, 0) = 0
            ORDER BY so2.so_version_number DESC, so2.so_id DESC
            LIMIT 1
        )
        WHERE ip.supervisor_id = ?
          AND (ip.internship_date_ended IS NULL OR ip.internship_date_ended >= CURRENT_DATE)
          AND COALESCE(intern_user.user_is_archived, 0) = 0
        ORDER BY p.program_name, intern_user.user_last_name, intern_user.user_first_name, ip.internship_id
    ");
    $stmt->execute([(int)$supervisorId]);
    $internships = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $internships[] = [
            'internship_id' => (int)$row['internship_id'],
            'internship_year' => $row['internship_year'] === null ? null : (int)$row['internship_year'],
            'internship_date_started' => $row['internship_date_started'],
            'program_id' => (int)$row['program_id'],
            'program_name' => (string)$row['program_name'],
            'intern_name' => trim((string)$row['user_first_name'] . ' ' . (string)$row['user_last_name']),
            'course_version' => $row['current_co_id'] === null ? null : [
                'id' => (int)$row['current_co_id'],
                'version' => $row['current_co_version'] === null ? null : (int)$row['current_co_version'],
            ],
            'student_version' => $row['current_so_id'] === null ? null : [
                'id' => (int)$row['current_so_id'],
                'version' => $row['current_so_version'] === null ? null : (int)$row['current_so_version'],
            ],
        ];
    }

    $proposalStmt = $db->prepare("
        SELECT mp.proposal_id, mp.program_id, p.program_name,
               mp.proposal_status, mp.proposal_note, mp.review_note,
               mp.created_at, mp.reviewed_at, mp.base_so_id,
               base_so.so_version_number AS base_so_version,
               approved_so.so_version_number AS approved_so_version
        FROM mappingproposals mp
        JOIN programs p ON p.program_id = mp.program_id
        JOIN studentoutcomes base_so ON base_so.so_id = mp.base_so_id
        LEFT JOIN studentoutcomes approved_so ON approved_so.so_id = mp.approved_so_id
        WHERE mp.submitted_by_user_id = ? AND mp.supervisor_id = ?
        ORDER BY mp.created_at DESC, mp.proposal_id DESC
        LIMIT 50
    ");
    $proposalStmt->execute([(int)$userId, (int)$supervisorId]);
    $proposals = array_map(static function ($row) {
        return [
            'proposal_id' => (int)$row['proposal_id'],
            'program_name' => (string)$row['program_name'],
            'status' => (string)$row['proposal_status'],
            'note' => (string)($row['proposal_note'] ?? ''),
            'review_note' => (string)($row['review_note'] ?? ''),
            'created_at' => $row['created_at'],
            'reviewed_at' => $row['reviewed_at'],
            'base_version' => $row['base_so_version'] === null ? null : (int)$row['base_so_version'],
            'approved_version' => $row['approved_so_version'] === null ? null : (int)$row['approved_so_version'],
        ];
    }, $proposalStmt->fetchAll(PDO::FETCH_ASSOC));

    return ['internships' => $internships, 'proposals' => $proposals];
}

function ipMappingBaseline(PDO $db, $supervisorId, $internshipId)
{
    $internship = ipMappingAssignedInternship($db, $supervisorId, $internshipId);
    list($courseVersion, $studentVersion) = ipMappingCurrentVersions($db, (int)$internship['program_id']);
    $snapshot = mappingGovernanceSnapshot($db, $courseVersion['id'], $studentVersion['id']);
    if (!$snapshot['course_outcomes'] || !$snapshot['student_outcomes']) {
        ipMappingError('The current PD version needs at least one Course Outcome and Student Outcome before an IP proposal can be submitted.', 409);
    }
    return [
        'internship_id' => (int)$internship['internship_id'],
        'program_id' => (int)$internship['program_id'],
        'program_name' => (string)$internship['program_name'],
        'course_version' => $courseVersion,
        'student_version' => $studentVersion,
        'snapshot_hash' => mappingGovernanceSnapshotHash($snapshot),
        'course_outcomes' => $snapshot['course_outcomes'],
        'student_outcomes' => $snapshot['student_outcomes'],
        'mapping' => mappingGovernanceMatrix($snapshot),
    ];
}

function ipMappingSubmit(PDO $db, $supervisorId, $userId, array $body)
{
    $internshipId = ipMappingPositiveInt($body['internship_id'] ?? null, 'internship');
    $courseVersionId = ipMappingPositiveInt($body['base_co_id'] ?? null, 'Course Outcome version');
    $studentVersionId = ipMappingPositiveInt($body['base_so_id'] ?? null, 'Student Outcome version');
    $mapping = $body['mapping'] ?? null;
    $note = trim((string)($body['note'] ?? ''));
    if (!is_array($mapping) || count($mapping) > 150) {
        ipMappingError('Provide the proposed mapping for the current Course Outcomes.', 400);
    }
    if (strlen($note) > 2000) {
        ipMappingError('Proposal notes must be 2,000 characters or fewer.', 400);
    }

    $db->beginTransaction();
    $internship = ipMappingAssignedInternship($db, $supervisorId, $internshipId, true);
    list($courseVersion, $studentVersion) = ipMappingCurrentVersions($db, (int)$internship['program_id'], true);
    if ($courseVersion['id'] !== $courseVersionId || $studentVersion['id'] !== $studentVersionId) {
        $db->rollBack();
        ipMappingError('The PD mapping changed. Reload the current mapping before submitting a proposal.', 409);
    }

    $snapshot = mappingGovernanceSnapshot($db, $courseVersionId, $studentVersionId);
    if (!$snapshot['course_outcomes'] || !$snapshot['student_outcomes']) {
        $db->rollBack();
        ipMappingError('The current PD version needs at least one Course Outcome and Student Outcome before an IP proposal can be submitted.', 409);
    }
    $courseIds = array_column($snapshot['course_outcomes'], 'id');
    $studentIds = array_fill_keys(array_column($snapshot['student_outcomes'], 'id'), true);
    $normalized = [];
    foreach ($mapping as $row) {
        if (!is_array($row)) {
            $db->rollBack();
            ipMappingError('Each mapping row must be an object.', 400);
        }
        $courseId = ipMappingPositiveInt($row['co_id'] ?? null, 'Course Outcome row');
        $studentOutcomeIds = $row['so_ids'] ?? null;
        if (!in_array($courseId, $courseIds, true) || !is_array($studentOutcomeIds)) {
            $db->rollBack();
            ipMappingError('A mapping row does not belong to the current program version.', 400);
        }
        if (array_key_exists($courseId, $normalized)) {
            $db->rollBack();
            ipMappingError('Duplicate Course Outcome mapping rows are not allowed.', 400);
        }
        $normalized[$courseId] = [];
        foreach ($studentOutcomeIds as $studentOutcomeId) {
            $studentOutcomeId = ipMappingPositiveInt($studentOutcomeId, 'Student Outcome');
            if (!isset($studentIds[$studentOutcomeId])) {
                $db->rollBack();
                ipMappingError('A selected Student Outcome is not part of the current PD version.', 400);
            }
            if (isset($normalized[$courseId][$studentOutcomeId])) {
                $db->rollBack();
                ipMappingError('Duplicate Student Outcome selections are not allowed.', 400);
            }
            $normalized[$courseId][$studentOutcomeId] = true;
        }
    }
    if (array_diff($courseIds, array_keys($normalized)) || array_diff(array_keys($normalized), $courseIds)) {
        $db->rollBack();
        ipMappingError('The proposal must include every current Course Outcome row.', 400);
    }

    $storedProposal = mappingGovernanceStoreProposal(
        $db,
        (int)$internship['program_id'],
        $userId,
        'ip',
        $courseVersionId,
        $studentVersionId,
        $snapshot,
        $normalized,
        $note,
        $internshipId,
        $supervisorId
    );

    $db->commit();
    return ['proposal_id' => $storedProposal['proposal_id'], 'status' => 'pending'];
}

try {
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method === 'GET') {
        $action = (string)($_GET['action'] ?? 'initialize');
        if ($action === 'initialize') {
            ipMappingRespond(['status' => 'success', 'data' => ipMappingInitialize($conn, $supervisorId, $userId)]);
        }
        if ($action === 'baseline') {
            $internshipId = ipMappingPositiveInt($_GET['internship_id'] ?? null, 'internship');
            ipMappingRespond([
                'status' => 'success',
                'data' => ipMappingBaseline($conn, $supervisorId, $internshipId),
            ]);
        }
        ipMappingError('Unknown mapping proposal request.', 400);
    }

    if ($method !== 'POST') {
        ipMappingError('Only GET and POST requests are supported.', 405);
    }
    $sessionToken = $_SESSION['csrf'] ?? '';
    $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($requestToken)
        || !hash_equals($sessionToken, $requestToken)) {
        ipMappingError('Your session verification expired. Refresh the page and try again.', 403);
    }
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body) || ($body['action'] ?? '') !== 'submit_proposal') {
        ipMappingError('A valid mapping proposal request is required.', 400);
    }
    ipMappingRespond([
        'status' => 'success',
        'data' => ipMappingSubmit($conn, $supervisorId, $userId, $body),
    ], 201);
} catch (PDOException $error) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('IP mapping proposal database error: ' . $error->getMessage());
    ipMappingError('The mapping proposal could not be completed. Please try again.', 500);
} catch (Throwable $error) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('IP mapping proposal error: ' . $error->getMessage());
    ipMappingError('The mapping proposal could not be completed. Please try again.', 500);
}
