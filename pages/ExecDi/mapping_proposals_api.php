<?php
require_once __DIR__ . '/auth.php';
$userId = requireProgramDirector(true);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../../utilities/database/database.php';
require_once __DIR__ . '/../../utilities/mapping_governance.php';
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function pdProposalRespond($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function pdProposalError($message, $status)
{
    pdProposalRespond(['status' => 'error', 'message' => $message], $status);
}

function pdProposalPositiveInt($value, $label)
{
    if (!is_int($value) && !is_string($value)) {
        pdProposalError('A valid ' . $label . ' is required.', 400);
    }
    $parsed = filter_var($value, FILTER_VALIDATE_INT);
    if ($parsed === false || $parsed <= 0) {
        pdProposalError('A valid ' . $label . ' is required.', 400);
    }
    return (int)$parsed;
}

function pdProposalRequireProgram(PDO $db, $userId, $programId, $lock = false)
{
    $query = "
        SELECT pd.program_id
        FROM programdirectors pd
        JOIN schoolusers su ON su.schooluser_id = pd.schooluser_id
        WHERE su.user_id = ? AND pd.program_id = ?
        LIMIT 1
    ";
    if ($lock) {
        $query .= ' FOR UPDATE';
    }
    $stmt = $db->prepare($query);
    $stmt->execute([(int)$userId, (int)$programId]);
    return $stmt->fetchColumn() !== false;
}

function pdProposalCurrentVersions(PDO $db, $programId, $lock = false)
{
    $courseVersion = mappingGovernanceCurrentVersion($db, $programId, 'course', $lock);
    $studentVersion = mappingGovernanceCurrentVersion($db, $programId, 'student', $lock);
    return [$courseVersion, $studentVersion];
}

function pdProposalMatrixRows(PDO $db, $proposalId, $table)
{
    $allowed = [
        'mappingproposalbaseitems' => 'co_content_id, so_content_id',
        'mappingproposalitems' => 'co_content_id, so_content_id',
    ];
    if (!isset($allowed[$table])) {
        throw new InvalidArgumentException('Unsupported proposal mapping table.');
    }
    $stmt = $db->prepare("
        SELECT {$allowed[$table]}
        FROM {$table}
        WHERE proposal_id = ?
        ORDER BY co_content_id, so_content_id
    ");
    $stmt->execute([(int)$proposalId]);
    $matrix = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $coId = (int)$row['co_content_id'];
        if (!isset($matrix[$coId])) {
            $matrix[$coId] = [];
        }
        $matrix[$coId][] = (int)$row['so_content_id'];
    }
    return $matrix;
}

function pdProposalInitialize(PDO $db, $userId)
{
    $programStmt = $db->prepare("
        SELECT DISTINCT p.program_id, p.program_name
        FROM programdirectors pd
        JOIN schoolusers su ON su.schooluser_id = pd.schooluser_id
        JOIN programs p ON p.program_id = pd.program_id
        WHERE su.user_id = ?
        ORDER BY p.program_name
    ");
    $programStmt->execute([(int)$userId]);
    $programs = $programStmt->fetchAll(PDO::FETCH_ASSOC);
    $programIds = array_map(static function ($program) {
        return (int)$program['program_id'];
    }, $programs);
    if (!$programIds) {
        return ['programs' => [], 'proposals' => []];
    }

    $placeholders = implode(',', array_fill(0, count($programIds), '?'));
    $stmt = $db->prepare("
        SELECT mp.proposal_id, mp.program_id, p.program_name,
               mp.internship_id, mp.supervisor_id, mp.submitted_by_user_id,
               mp.submission_role,
               mp.base_so_id, mp.base_co_id, mp.base_snapshot_hash,
               mp.proposal_status, mp.proposal_note, mp.review_note,
               mp.created_at, mp.reviewed_at,
               base_so.so_version_number AS base_so_version,
               base_co.co_version_number AS base_co_version,
               approved_so.so_version_number AS approved_so_version,
               submitter_user.user_first_name AS submitter_first_name,
               submitter_user.user_last_name AS submitter_last_name,
               intern_user.user_first_name AS intern_first_name,
               intern_user.user_last_name AS intern_last_name
        FROM mappingproposals mp
        JOIN programs p ON p.program_id = mp.program_id
        JOIN studentoutcomes base_so ON base_so.so_id = mp.base_so_id
        JOIN courseoutcomes base_co ON base_co.co_id = mp.base_co_id
        LEFT JOIN users submitter_user ON submitter_user.user_id = mp.submitted_by_user_id
        LEFT JOIN internships ip ON ip.internship_id = mp.internship_id
        LEFT JOIN interns i ON i.intern_id = ip.intern_id
        LEFT JOIN schoolusers intern_su ON intern_su.schooluser_id = i.schooluser_id
        LEFT JOIN users intern_user ON intern_user.user_id = intern_su.user_id
        LEFT JOIN studentoutcomes approved_so ON approved_so.so_id = mp.approved_so_id
        WHERE mp.program_id IN ($placeholders)
        ORDER BY CASE mp.proposal_status WHEN 'pending' THEN 0 WHEN 'stale' THEN 1 ELSE 2 END,
                 mp.created_at DESC, mp.proposal_id DESC
        LIMIT 100
    ");
    $stmt->execute($programIds);
    $proposals = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $proposalId = (int)$row['proposal_id'];
        $programId = (int)$row['program_id'];
        $status = (string)$row['proposal_status'];
        list($courseVersion, $studentVersion) = pdProposalCurrentVersions($db, $programId);
        $currentHash = null;
        if ($courseVersion && $studentVersion) {
            $currentSnapshot = mappingGovernanceSnapshot($db, $courseVersion['id'], $studentVersion['id']);
            $currentHash = mappingGovernanceSnapshotHash($currentSnapshot);
        }
        if (
            $status === 'pending'
            && (
                !$courseVersion || !$studentVersion
                || $courseVersion['id'] !== (int)$row['base_co_id']
                || $studentVersion['id'] !== (int)$row['base_so_id']
                || !hash_equals((string)$row['base_snapshot_hash'], (string)$currentHash)
            )
        ) {
            $stale = $db->prepare("
                UPDATE mappingproposals
                SET proposal_status = 'stale'
                WHERE proposal_id = ? AND proposal_status = 'pending'
            ");
            $stale->execute([$proposalId]);
            $status = 'stale';
        }

        $courseSnapshots = $db->prepare("
            SELECT co_content_id, co_content_text
            FROM mappingproposalcourseoutcomes
            WHERE proposal_id = ?
            ORDER BY co_content_id
        ");
        $courseSnapshots->execute([$proposalId]);
        $studentSnapshots = $db->prepare("
            SELECT so_content_id, so_content_text
            FROM mappingproposalstudentoutcomes
            WHERE proposal_id = ?
            ORDER BY so_content_id
        ");
        $studentSnapshots->execute([$proposalId]);

        $proposals[] = [
            'proposal_id' => $proposalId,
            'program_id' => $programId,
            'program_name' => (string)$row['program_name'],
            'submission_role' => $row['submission_role'] === 'io' ? 'io' : 'ip',
            'internship_id' => $row['internship_id'] === null ? null : (int)$row['internship_id'],
            'intern_name' => trim((string)$row['intern_first_name'] . ' ' . (string)$row['intern_last_name']),
            'submitter_name' => trim((string)$row['submitter_first_name'] . ' ' . (string)$row['submitter_last_name']),
            'status' => $status,
            'note' => (string)($row['proposal_note'] ?? ''),
            'review_note' => (string)($row['review_note'] ?? ''),
            'created_at' => $row['created_at'],
            'reviewed_at' => $row['reviewed_at'],
            'base_so_version' => $row['base_so_version'] === null ? null : (int)$row['base_so_version'],
            'base_co_version' => $row['base_co_version'] === null ? null : (int)$row['base_co_version'],
            'approved_so_version' => $row['approved_so_version'] === null ? null : (int)$row['approved_so_version'],
            'course_outcomes' => array_map(static function ($item) {
                return ['id' => (int)$item['co_content_id'], 'text' => (string)$item['co_content_text']];
            }, $courseSnapshots->fetchAll(PDO::FETCH_ASSOC)),
            'student_outcomes' => array_map(static function ($item) {
                return ['id' => (int)$item['so_content_id'], 'text' => (string)$item['so_content_text']];
            }, $studentSnapshots->fetchAll(PDO::FETCH_ASSOC)),
            'base_mapping' => pdProposalMatrixRows($db, $proposalId, 'mappingproposalbaseitems'),
            'proposed_mapping' => pdProposalMatrixRows($db, $proposalId, 'mappingproposalitems'),
        ];
    }

    return [
        'programs' => array_map(static function ($program) {
            return ['id' => (int)$program['program_id'], 'name' => (string)$program['program_name']];
        }, $programs),
        'proposals' => $proposals,
    ];
}

function pdProposalReview(PDO $db, $userId, array $body)
{
    $proposalId = pdProposalPositiveInt($body['proposal_id'] ?? null, 'proposal');
    $decision = (string)($body['decision'] ?? '');
    $reviewNote = trim((string)($body['review_note'] ?? ''));
    if (!in_array($decision, ['approve', 'reject'], true)) {
        pdProposalError('Choose approve or reject for this proposal.', 400);
    }
    if (strlen($reviewNote) > 2000) {
        pdProposalError('Review notes must be 2,000 characters or fewer.', 400);
    }
    if ($decision === 'reject' && $reviewNote === '') {
        pdProposalError('Add a short reason when rejecting a proposal.', 400);
    }

    $db->beginTransaction();
    $proposalStmt = $db->prepare("
        SELECT proposal_id, program_id, internship_id, supervisor_id, base_so_id,
               base_co_id, base_snapshot_hash, proposal_status
        FROM mappingproposals
        WHERE proposal_id = ?
        LIMIT 1
        FOR UPDATE
    ");
    $proposalStmt->execute([$proposalId]);
    $proposal = $proposalStmt->fetch(PDO::FETCH_ASSOC);
    if (!$proposal) {
        $db->rollBack();
        pdProposalError('The mapping proposal was not found.', 404);
    }
    $proposal['proposal_id'] = (int)$proposal['proposal_id'];
    $proposal['program_id'] = (int)$proposal['program_id'];
    $proposal['base_so_id'] = (int)$proposal['base_so_id'];
    $proposal['base_co_id'] = (int)$proposal['base_co_id'];

    if (!pdProposalRequireProgram($db, $userId, $proposal['program_id'], true)) {
        $db->rollBack();
        pdProposalError('This program is not assigned to your account.', 403);
    }
    if ($proposal['proposal_status'] !== 'pending') {
        $db->rollBack();
        pdProposalError('Only pending proposals can be reviewed.', 409);
    }

    list($currentCourse, $currentStudent) = pdProposalCurrentVersions($db, $proposal['program_id'], true);
    if (!$currentCourse || !$currentStudent) {
        $db->prepare("
            UPDATE mappingproposals
            SET proposal_status = 'stale'
            WHERE proposal_id = ? AND proposal_status = 'pending'
        ")->execute([$proposalId]);
        $db->commit();
        return ['status' => 'stale', 'message' => 'The PD mapping is no longer available. Ask the submitter to create a new proposal.'];
    }

    $lockCourseRows = $db->prepare('SELECT co_content_id FROM courseoutcomescontents WHERE co_id = ? FOR UPDATE');
    $lockCourseRows->execute([$currentCourse['id']]);
    $lockCourseRows->fetchAll(PDO::FETCH_COLUMN);
    $lockStudentRows = $db->prepare('SELECT so_content_id FROM studentoutcomescontents WHERE so_id = ? FOR UPDATE');
    $lockStudentRows->execute([$currentStudent['id']]);
    $lockStudentRows->fetchAll(PDO::FETCH_COLUMN);
    $lockAssociations = $db->prepare("
        SELECT coso.coso_id
        FROM courseoutcomesstudentoutcomes coso
        JOIN courseoutcomescontents coc ON coc.co_content_id = coso.co_content_id
        JOIN studentoutcomescontents soc ON soc.so_content_id = coso.so_content_id
        WHERE coc.co_id = ? AND soc.so_id = ?
        FOR UPDATE
    ");
    $lockAssociations->execute([$currentCourse['id'], $currentStudent['id']]);
    $lockAssociations->fetchAll(PDO::FETCH_COLUMN);

    $currentSnapshot = mappingGovernanceSnapshot($db, $currentCourse['id'], $currentStudent['id']);
    $currentHash = mappingGovernanceSnapshotHash($currentSnapshot);
    if (
        $currentCourse['id'] !== $proposal['base_co_id']
        || $currentStudent['id'] !== $proposal['base_so_id']
        || !hash_equals((string)$proposal['base_snapshot_hash'], $currentHash)
    ) {
        $db->prepare("
            UPDATE mappingproposals
            SET proposal_status = 'stale'
            WHERE proposal_id = ? AND proposal_status = 'pending'
        ")->execute([$proposalId]);
        $db->commit();
        return ['status' => 'stale', 'message' => 'The PD mapping changed after this proposal was submitted. Ask the submitter to review the current mapping and submit again.'];
    }

    if ($decision === 'reject') {
        $update = $db->prepare("
            UPDATE mappingproposals
            SET proposal_status = 'rejected',
                reviewed_by_user_id = ?,
                reviewed_at = NOW(),
                review_note = ?
            WHERE proposal_id = ? AND proposal_status = 'pending'
        ");
        $update->execute([(int)$userId, $reviewNote, $proposalId]);
        $db->commit();
        return ['status' => 'rejected', 'message' => 'The proposal was rejected.'];
    }

    $version = mappingGovernancePromoteProposal($db, $proposal, $currentStudent, $userId);
    $update = $db->prepare("
        UPDATE mappingproposals
        SET proposal_status = 'approved',
            reviewed_by_user_id = ?,
            reviewed_at = NOW(),
            review_note = ?,
            approved_so_id = ?
        WHERE proposal_id = ? AND proposal_status = 'pending'
    ");
    $update->execute([(int)$userId, $reviewNote !== '' ? $reviewNote : null, $version['so_id'], $proposalId]);

    $staleOthers = $db->prepare("
        UPDATE mappingproposals
        SET proposal_status = 'stale'
        WHERE program_id = ? AND proposal_id <> ? AND proposal_status = 'pending'
    ");
    $staleOthers->execute([$proposal['program_id'], $proposalId]);
    $db->commit();

    return [
        'status' => 'approved',
        'message' => 'The proposal is now the official program mapping.',
        'version' => $version['version'],
        'updated_internship_count' => $version['updated_internship_count'],
    ];
}

try {
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method === 'GET') {
        if ((string)($_GET['action'] ?? 'initialize') !== 'initialize') {
            pdProposalError('Unknown mapping proposal request.', 400);
        }
        pdProposalRespond(['status' => 'success', 'data' => pdProposalInitialize($conn, $userId)]);
    }
    if ($method !== 'POST') {
        pdProposalError('Only GET and POST requests are supported.', 405);
    }

    $sessionToken = $_SESSION['csrf'] ?? '';
    $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($requestToken)
        || !hash_equals($sessionToken, $requestToken)) {
        pdProposalError('Your session verification expired. Refresh the page and try again.', 403);
    }
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body) || ($body['action'] ?? '') !== 'review_proposal') {
        pdProposalError('A valid mapping proposal review request is required.', 400);
    }
    pdProposalRespond([
        'status' => 'success',
        'data' => pdProposalReview($conn, $userId, $body),
    ]);
} catch (PDOException $error) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('PD mapping proposal database error: ' . $error->getMessage());
    pdProposalError('The mapping proposal could not be reviewed. Please try again.', 500);
} catch (Throwable $error) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('PD mapping proposal error: ' . $error->getMessage());
    pdProposalError('The mapping proposal could not be reviewed. Please try again.', 500);
}
