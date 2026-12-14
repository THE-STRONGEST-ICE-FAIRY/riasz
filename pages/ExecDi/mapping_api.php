<?php
require_once __DIR__ . '/auth.php';
$userId = requireExecutiveDirector(true);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../../utilities/database/database.php';
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function edMappingRespond($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function edMappingError($message, $status, $code = null)
{
    $payload = ['status' => 'error', 'message' => $message];
    if ($code !== null) {
        $payload['code'] = $code;
    }
    edMappingRespond($payload, $status);
}

function edMappingPositiveInt($value, $label)
{
    if (!is_int($value) && !is_string($value)) {
        edMappingError('A valid ' . $label . ' is required.', 400);
    }
    $parsed = filter_var($value, FILTER_VALIDATE_INT);
    if ($parsed === false || $parsed <= 0) {
        edMappingError('A valid ' . $label . ' is required.', 400);
    }
    return (int)$parsed;
}

function edMappingRequireProgram(PDO $db, $userId, $programId)
{
    $stmt = $db->prepare("
        SELECT p.program_id
        FROM executivedirectors ed
        JOIN schoolusers ed_su ON ed_su.schooluser_id = ed.schooluser_id
        JOIN programs p ON p.school_id = ed.school_id
        WHERE ed_su.user_id = ? AND p.program_id = ?
        LIMIT 1
    ");
    $stmt->execute([$userId, $programId]);
    return $stmt->fetchColumn() !== false;
}

function edMappingCurrentVersion(PDO $db, $programId, $type)
{
    if ($type === 'course') {
        $query = "
            SELECT co_id AS id, co_version_number AS version, co_date_created AS created_at
            FROM courseoutcomes
            WHERE program_id = ? AND COALESCE(co_is_archived, 0) = 0
            ORDER BY co_version_number DESC, co_id DESC
            LIMIT 1
        ";
    } else {
        $query = "
            SELECT so_id AS id, so_version_number AS version, so_date_created AS created_at
            FROM studentoutcomes
            WHERE program_id = ? AND COALESCE(so_is_archived, 0) = 0
            ORDER BY so_version_number DESC, so_id DESC
            LIMIT 1
        ";
    }
    $stmt = $db->prepare($query);
    $stmt->execute([$programId]);
    $version = $stmt->fetch(PDO::FETCH_ASSOC);
    return $version ?: null;
}

function edMappingStudentOutcomeRows(PDO $db, $versionId)
{
    $stmt = $db->prepare("
        SELECT so_content_id, so_content_text
        FROM studentoutcomescontents
        WHERE so_id = ?
        ORDER BY so_content_id
    ");
    $stmt->execute([$versionId]);
    $outcomes = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $outcomes[] = [
            'id' => (int)$row['so_content_id'],
            'text' => (string)$row['so_content_text'],
        ];
    }
    return $outcomes;
}

function edMappingCourseOutcomeRows(PDO $db, $courseVersionId, $studentVersionId)
{
    if ($courseVersionId === null) {
        return [];
    }
    $stmt = $db->prepare("
        SELECT coc.co_content_id, coc.co_content_text, soc.so_content_id
        FROM courseoutcomescontents coc
        LEFT JOIN courseoutcomesstudentoutcomes coso
            ON coso.co_content_id = coc.co_content_id
        LEFT JOIN studentoutcomescontents soc
            ON soc.so_content_id = coso.so_content_id
           AND soc.so_id = ?
        WHERE coc.co_id = ?
        ORDER BY coc.co_content_id, soc.so_content_id
    ");
    $stmt->execute([$studentVersionId === null ? 0 : $studentVersionId, $courseVersionId]);
    $outcomes = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $contentId = (int)$row['co_content_id'];
        if (!isset($outcomes[$contentId])) {
            $outcomes[$contentId] = [
                'id' => $contentId,
                'text' => (string)$row['co_content_text'],
                'student_outcome_ids' => [],
            ];
        }
        if (
            $row['so_content_id'] !== null
            && !in_array((int)$row['so_content_id'], $outcomes[$contentId]['student_outcome_ids'], true)
        ) {
            $outcomes[$contentId]['student_outcome_ids'][] = (int)$row['so_content_id'];
        }
    }
    return array_values($outcomes);
}

function edMappingProgramDirectors(PDO $db, $programId)
{
    $stmt = $db->prepare("
        SELECT DISTINCT
            u.user_last_name,
            u.user_first_name,
            CONCAT_WS(' ', NULLIF(TRIM(u.user_first_name), ''), NULLIF(TRIM(u.user_last_name), '')) AS director_name
        FROM programdirectors pd
        JOIN schoolusers su ON su.schooluser_id = pd.schooluser_id
        JOIN users u ON u.user_id = su.user_id
        WHERE pd.program_id = ?
          AND COALESCE(u.user_is_archived, 0) = 0
        ORDER BY u.user_last_name, u.user_first_name
    ");
    $stmt->execute([$programId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return array_values(array_filter(array_map(
        static fn($row) => trim((string)($row['director_name'] ?? '')),
        $rows
    )));
}


function edMappingProgramData(PDO $db, array $program)
{
    $programId = (int)$program['program_id'];
    $courseVersion = edMappingCurrentVersion($db, $programId, 'course');
    $studentVersion = edMappingCurrentVersion($db, $programId, 'student');

    $previousOutcomesStmt = $db->prepare("
        SELECT soc.so_content_id, soc.so_content_text, so.so_id, so.so_version_number
        FROM studentoutcomes so
        JOIN studentoutcomescontents soc ON soc.so_id = so.so_id
        WHERE so.program_id = ? AND COALESCE(so.so_is_archived, 0) = 1
        ORDER BY so.so_version_number DESC, soc.so_content_id
    ");
    $previousOutcomesStmt->execute([$programId]);
    $previousOutcomes = array_map(static function ($outcome) {
        return [
            'id' => (int)$outcome['so_content_id'],
            'text' => (string)$outcome['so_content_text'],
            'version_id' => (int)$outcome['so_id'],
            'version' => $outcome['so_version_number'] === null
                ? null
                : (int)$outcome['so_version_number'],
        ];
    }, $previousOutcomesStmt->fetchAll(PDO::FETCH_ASSOC));

    $versionStmt = $db->prepare("
        SELECT so.so_id, so.so_version_number, so.so_date_created, so.so_is_archived,
               COUNT(soc.so_content_id) AS item_count
        FROM studentoutcomes so
        LEFT JOIN studentoutcomescontents soc ON soc.so_id = so.so_id
        WHERE so.program_id = ?
        GROUP BY so.so_id, so.so_version_number, so.so_date_created, so.so_is_archived
        ORDER BY so.so_version_number DESC, so.so_id DESC
    ");
    $versionStmt->execute([$programId]);
    $versions = array_map(static function ($version) {
        return [
            'id' => (int)$version['so_id'],
            'version' => $version['so_version_number'] === null ? null : (int)$version['so_version_number'],
            'created_at' => $version['so_date_created'],
            'is_archived' => (bool)$version['so_is_archived'],
            'item_count' => (int)$version['item_count'],
        ];
    }, $versionStmt->fetchAll(PDO::FETCH_ASSOC));

    $pendingStmt = $db->prepare("
        SELECT proposal_id, submission_role
        FROM mappingproposals
        WHERE program_id = ? AND proposal_status = 'pending'
        ORDER BY created_at DESC, proposal_id DESC
        LIMIT 1
    ");
    $pendingStmt->execute([$programId]);
    $pendingProposal = $pendingStmt->fetch(PDO::FETCH_ASSOC);

    return [
        'program_id' => $programId,
        'program_name' => $program['program_name'],
        'school_name' => $program['school_name'],
        'program_directors' => edMappingProgramDirectors($db, $programId),
        'course_outcome_id' => $courseVersion === null ? null : (int)$courseVersion['id'],
        'course_outcome_version' => $courseVersion === null || $courseVersion['version'] === null
            ? null
            : (int)$courseVersion['version'],
        'student_outcome_id' => $studentVersion === null ? null : (int)$studentVersion['id'],
        'student_outcome_version' => $studentVersion === null || $studentVersion['version'] === null
            ? null
            : (int)$studentVersion['version'],
        'course_outcomes' => edMappingCourseOutcomeRows(
            $db,
            $courseVersion === null ? null : (int)$courseVersion['id'],
            $studentVersion === null ? null : (int)$studentVersion['id']
        ),
        'student_outcomes' => $studentVersion === null
            ? []
            : edMappingStudentOutcomeRows($db, (int)$studentVersion['id']),
        'previous_student_outcomes' => $previousOutcomes,
        'student_outcome_versions' => $versions,
        'pending_mapping_proposal' => $pendingProposal ? [
            'proposal_id' => (int)$pendingProposal['proposal_id'],
            'submission_role' => (string)$pendingProposal['submission_role'],
        ] : null,
    ];
}

function edMappingHistory(PDO $db, $userId, $programId, $versionId)
{
    if (!edMappingRequireProgram($db, $userId, $programId)) {
        edMappingError('This program does not belong to your assigned school.', 403);
    }
    $versionStmt = $db->prepare("
        SELECT so.so_id, so.so_version_number, so.so_date_created
        FROM studentoutcomes so
        WHERE so.so_id = ? AND so.program_id = ?
          AND COALESCE(so.so_is_archived, 0) = 1
        LIMIT 1
    ");
    $versionStmt->execute([$versionId, $programId]);
    $version = $versionStmt->fetch(PDO::FETCH_ASSOC);
    if (!$version) {
        edMappingError('The archived mapping version was not found.', 404);
    }

    $programStmt = $db->prepare("
        SELECT p.program_name, s.school_name
        FROM programs p
        LEFT JOIN schools s ON s.school_id = p.school_id
        WHERE p.program_id = ?
        LIMIT 1
    ");
    $programStmt->execute([$programId]);
    $program = $programStmt->fetch(PDO::FETCH_ASSOC);
    $studentOutcomes = edMappingStudentOutcomeRows($db, (int)$version['so_id']);

    $courseVersionStmt = $db->prepare("
        SELECT DISTINCT co.co_id, co.co_version_number, co.co_is_archived, co.co_date_created
        FROM courseoutcomes co
        JOIN courseoutcomescontents coc ON coc.co_id = co.co_id
        JOIN courseoutcomesstudentoutcomes coso ON coso.co_content_id = coc.co_content_id
        JOIN studentoutcomescontents soc ON soc.so_content_id = coso.so_content_id
        WHERE co.program_id = ? AND soc.so_id = ?
        ORDER BY co.co_version_number DESC, co.co_id DESC
    ");
    $courseVersionStmt->execute([$programId, (int)$version['so_id']]);
    $courseVersions = [];
    foreach ($courseVersionStmt->fetchAll(PDO::FETCH_ASSOC) as $courseVersion) {
        $courseVersions[] = [
            'id' => (int)$courseVersion['co_id'],
            'version' => $courseVersion['co_version_number'] === null
                ? null
                : (int)$courseVersion['co_version_number'],
            'is_archived' => (bool)$courseVersion['co_is_archived'],
            'course_outcomes' => edMappingCourseOutcomeRows(
                $db,
                (int)$courseVersion['co_id'],
                (int)$version['so_id']
            ),
        ];
    }

    return [
        'program_label' => trim(($program['school_name'] ?? '') . ' — ' . ($program['program_name'] ?? ''), ' —'),
        'version' => $version['so_version_number'] === null ? (int)$version['so_id'] : (int)$version['so_version_number'],
        'created_at' => $version['so_date_created'],
        'student_outcomes' => $studentOutcomes,
        'course_outcome_versions' => $courseVersions,
    ];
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
    if (!in_array($role, ['executive', 'executive director'], true)) {
        edMappingError('This account is not an active executive director.', 403);
    }

    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method === 'GET') {
        $action = (string)($_GET['action'] ?? 'initialize');
        if ($action === 'initialize') {
            $programStmt = $conn->prepare("
                SELECT DISTINCT p.program_id, p.program_name, s.school_name
                FROM executivedirectors ed
                JOIN schoolusers ed_su ON ed_su.schooluser_id = ed.schooluser_id
                JOIN programs p ON p.school_id = ed.school_id
                LEFT JOIN schools s ON s.school_id = p.school_id
                WHERE ed_su.user_id = ?
                ORDER BY s.school_name, p.program_name
            ");
            $programStmt->execute([$userId]);
            $programs = array_map(static function ($program) use ($conn) {
                return edMappingProgramData($conn, $program);
            }, $programStmt->fetchAll(PDO::FETCH_ASSOC));
            edMappingRespond(['status' => 'success', 'programs' => $programs]);
        }
        if ($action === 'history') {
            $programId = edMappingPositiveInt($_GET['program_id'] ?? null, 'program');
            $versionId = edMappingPositiveInt($_GET['version_id'] ?? null, 'mapping version');
            edMappingRespond([
                'status' => 'success',
                'data' => edMappingHistory($conn, $userId, $programId, $versionId),
            ]);
        }
        edMappingError('Unknown mapping request.', 400);
    }

    edMappingError('Executive Directors have read-only access to program mappings.', 403);
} catch (Throwable $error) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('[ED mapping] ' . $error->getMessage());
    edMappingError('The mapping request could not be completed. Please try again.', 500);
}
