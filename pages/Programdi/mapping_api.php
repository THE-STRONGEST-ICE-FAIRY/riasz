<?php
require_once __DIR__ . '/auth.php';
$userId = requireProgramDirector(true);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../../utilities/database/database.php';
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function pdMappingRespond($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function pdMappingError($message, $status, $code = null)
{
    $payload = ['status' => 'error', 'message' => $message];
    if ($code !== null) {
        $payload['code'] = $code;
    }
    pdMappingRespond($payload, $status);
}

function pdMappingPositiveInt($value, $label)
{
    if (!is_int($value) && !is_string($value)) {
        pdMappingError('A valid ' . $label . ' is required.', 400);
    }
    $parsed = filter_var($value, FILTER_VALIDATE_INT);
    if ($parsed === false || $parsed <= 0) {
        pdMappingError('A valid ' . $label . ' is required.', 400);
    }
    return (int)$parsed;
}

function pdMappingRequireProgram(PDO $db, $userId, $programId, $lock = false)
{
    $query = "
        SELECT pd.program_id
        FROM programdirectors pd
        JOIN schoolusers pd_su ON pd_su.schooluser_id = pd.schooluser_id
        WHERE pd_su.user_id = ? AND pd.program_id = ?
        LIMIT 1
    ";
    if ($lock) {
        $query .= ' FOR UPDATE';
    }
    $stmt = $db->prepare($query);
    $stmt->execute([$userId, $programId]);
    return $stmt->fetchColumn() !== false;
}

function pdMappingCurrentVersion(PDO $db, $programId, $type, $lock = false)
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
    if ($lock) {
        $query .= ' FOR UPDATE';
    }
    $stmt = $db->prepare($query);
    $stmt->execute([$programId]);
    $version = $stmt->fetch(PDO::FETCH_ASSOC);
    return $version ?: null;
}

function pdMappingRequireNoPendingProposal(PDO $db, $programId)
{
    $stmt = $db->prepare("
        SELECT proposal_id
        FROM mappingproposals
        WHERE program_id = ? AND proposal_status = 'pending'
        LIMIT 1
    ");
    $stmt->execute([(int)$programId]);
    if ($stmt->fetchColumn() !== false) {
        $db->rollBack();
        pdMappingError(
            'Resolve the pending mapping request before editing outcomes or creating another mapping version.',
            409,
            'pending_mapping_proposal'
        );
    }
}

function pdMappingStudentOutcomeRows(PDO $db, $versionId)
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

function pdMappingCourseOutcomeRows(PDO $db, $courseVersionId, $studentVersionId)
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

function pdMappingProgramData(PDO $db, array $program)
{
    $programId = (int)$program['program_id'];
    $courseVersion = pdMappingCurrentVersion($db, $programId, 'course');
    $studentVersion = pdMappingCurrentVersion($db, $programId, 'student');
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
        'course_outcome_id' => $courseVersion === null ? null : (int)$courseVersion['id'],
        'course_outcome_version' => $courseVersion === null || $courseVersion['version'] === null
            ? null
            : (int)$courseVersion['version'],
        'student_outcome_id' => $studentVersion === null ? null : (int)$studentVersion['id'],
        'student_outcome_version' => $studentVersion === null || $studentVersion['version'] === null
            ? null
            : (int)$studentVersion['version'],
        'course_outcomes' => pdMappingCourseOutcomeRows(
            $db,
            $courseVersion === null ? null : (int)$courseVersion['id'],
            $studentVersion === null ? null : (int)$studentVersion['id']
        ),
        'student_outcomes' => $studentVersion === null
            ? []
            : pdMappingStudentOutcomeRows($db, (int)$studentVersion['id']),
        'previous_student_outcomes' => $previousOutcomes,
        'student_outcome_versions' => $versions,
        'pending_mapping_proposal' => $pendingProposal ? [
            'proposal_id' => (int)$pendingProposal['proposal_id'],
            'submission_role' => (string)$pendingProposal['submission_role'],
        ] : null,
    ];
}

function pdMappingHistory(PDO $db, $userId, $programId, $versionId)
{
    if (!pdMappingRequireProgram($db, $userId, $programId)) {
        pdMappingError('This program is not assigned to your account.', 403);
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
        pdMappingError('The archived mapping version was not found.', 404);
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
    $studentOutcomes = pdMappingStudentOutcomeRows($db, (int)$version['so_id']);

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
            'course_outcomes' => pdMappingCourseOutcomeRows(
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

function pdMappingBody()
{
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) {
        pdMappingError('A valid JSON request body is required.', 400);
    }
    return $body;
}

function pdMappingCreateFile(PDO $db, $userId, $programId)
{
    $db->beginTransaction();
    if (!pdMappingRequireProgram($db, $userId, $programId, true)) {
        $db->rollBack();
        pdMappingError('This program is not assigned to your account.', 403);
    }
    pdMappingRequireNoPendingProposal($db, $programId);
    if (pdMappingCurrentVersion($db, $programId, 'student', true)) {
        $db->rollBack();
        pdMappingError('Submit the ongoing version before creating another file.', 409);
    }

    $previousStmt = $db->prepare("
        SELECT so_id, so_version_number
        FROM studentoutcomes
        WHERE program_id = ?
        ORDER BY so_version_number DESC, so_id DESC
        LIMIT 1
        FOR UPDATE
    ");
    $previousStmt->execute([$programId]);
    $previous = $previousStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    $versionNumber = $previous && $previous['so_version_number'] !== null
        ? (int)$previous['so_version_number'] + 1
        : 1;

    $insertVersion = $db->prepare("
        INSERT INTO studentoutcomes
            (program_id, so_version_number, so_version_comments, so_date_created, so_is_archived)
        VALUES (?, ?, 'Draft', NOW(), 0)
    ");
    $insertVersion->execute([$programId, $versionNumber]);
    $newVersionId = (int)$db->lastInsertId();

    if ($previous) {
        $previousContents = $db->prepare("
            SELECT so_content_id, so_content_text
            FROM studentoutcomescontents
            WHERE so_id = ?
            ORDER BY so_content_id
        ");
        $previousContents->execute([(int)$previous['so_id']]);
        $insertContent = $db->prepare("
            INSERT INTO studentoutcomescontents (so_id, so_content_text)
            VALUES (?, ?)
        ");
        $copiedIds = [];
        foreach ($previousContents->fetchAll(PDO::FETCH_ASSOC) as $content) {
            $insertContent->execute([$newVersionId, $content['so_content_text']]);
            $copiedIds[(int)$content['so_content_id']] = (int)$db->lastInsertId();
        }

        $courseVersion = pdMappingCurrentVersion($db, $programId, 'course', true);
        if ($courseVersion && $copiedIds) {
            $oldIds = array_keys($copiedIds);
            $placeholders = implode(',', array_fill(0, count($oldIds), '?'));
            $oldMappings = $db->prepare("
                SELECT coso.co_content_id, coso.so_content_id
                FROM courseoutcomesstudentoutcomes coso
                JOIN courseoutcomescontents coc ON coc.co_content_id = coso.co_content_id
                WHERE coc.co_id = ? AND coso.so_content_id IN ($placeholders)
                ORDER BY coso.coso_id
            ");
            $oldMappings->execute(array_merge([(int)$courseVersion['id']], $oldIds));
            $insertMapping = $db->prepare("
                INSERT INTO courseoutcomesstudentoutcomes (so_content_id, co_content_id)
                VALUES (?, ?)
            ");
            $copiedPairs = [];
            foreach ($oldMappings->fetchAll(PDO::FETCH_ASSOC) as $mapping) {
                $newSoId = $copiedIds[(int)$mapping['so_content_id']];
                $coId = (int)$mapping['co_content_id'];
                $pair = $coId . ':' . $newSoId;
                if (!isset($copiedPairs[$pair])) {
                    $insertMapping->execute([$newSoId, $coId]);
                    $copiedPairs[$pair] = true;
                }
            }
        }
    }

    $db->commit();
    return ['id' => $newVersionId, 'version' => $versionNumber];
}

function pdMappingSaveStudentOutcomes(PDO $db, $userId, array $body)
{
    $programId = pdMappingPositiveInt($body['program_id'] ?? null, 'program');
    $versionId = pdMappingPositiveInt($body['version_id'] ?? null, 'Student Outcomes version');
    $outcomes = $body['outcomes'] ?? null;
    if (!is_array($outcomes) || count($outcomes) > 150) {
        pdMappingError('Student Outcomes must be provided (maximum 150).', 400);
    }

    $normalized = [];
    $seenIds = [];
    foreach ($outcomes as $outcome) {
        if (!is_array($outcome)) {
            pdMappingError('Each Student Outcome must be an object.', 400);
        }
        $id = $outcome['id'] ?? null;
        if ($id !== null && $id !== '') {
            $id = pdMappingPositiveInt($id, 'Student Outcome row');
            if (isset($seenIds[$id])) {
                pdMappingError('Duplicate Student Outcome rows are not allowed.', 400);
            }
            $seenIds[$id] = true;
        } else {
            $id = null;
        }
        $text = trim((string)($outcome['text'] ?? ''));
        if ($text === '' || strlen($text) > 10000) {
            pdMappingError('Each Student Outcome needs a description (maximum 10,000 characters).', 400);
        }
        $normalized[] = ['id' => $id, 'text' => $text];
    }

    $db->beginTransaction();
    if (!pdMappingRequireProgram($db, $userId, $programId, true)) {
        $db->rollBack();
        pdMappingError('This program is not assigned to your account.', 403);
    }
    pdMappingRequireNoPendingProposal($db, $programId);
    $versionStmt = $db->prepare("
        SELECT so_id
        FROM studentoutcomes
        WHERE so_id = ? AND program_id = ? AND COALESCE(so_is_archived, 0) = 0
        LIMIT 1
        FOR UPDATE
    ");
    $versionStmt->execute([$versionId, $programId]);
    if ($versionStmt->fetchColumn() === false) {
        $db->rollBack();
        pdMappingError('This Student Outcomes version is not editable.', 409);
    }

    $existingStmt = $db->prepare("
        SELECT so_content_id, so_content_text
        FROM studentoutcomescontents
        WHERE so_id = ?
        ORDER BY so_content_id
        FOR UPDATE
    ");
    $existingStmt->execute([$versionId]);
    $existingRows = $existingStmt->fetchAll(PDO::FETCH_ASSOC);
    $existingIds = array_map(static function ($row) {
        return (int)$row['so_content_id'];
    }, $existingRows);
    $existingTexts = [];
    foreach ($existingRows as $row) {
        $existingTexts[(int)$row['so_content_id']] = (string)$row['so_content_text'];
    }
    $keptIds = array_filter(array_column($normalized, 'id'));
    if (array_diff($keptIds, $existingIds)) {
        $db->rollBack();
        pdMappingError('A Student Outcome row does not belong to this version.', 400);
    }

    $insert = $db->prepare("
        INSERT INTO studentoutcomescontents (so_id, so_content_text)
        VALUES (?, ?)
    ");
    $update = $db->prepare("
        UPDATE studentoutcomescontents
        SET so_content_text = ?
        WHERE so_content_id = ? AND so_id = ?
    ");
    foreach ($normalized as $outcome) {
        if ($outcome['id'] === null) {
            $insert->execute([$versionId, $outcome['text']]);
        } else {
            $update->execute([$outcome['text'], $outcome['id'], $versionId]);
        }
    }

    $removedIds = array_values(array_diff($existingIds, $keptIds));
    $historyUsage = $db->prepare("
        SELECT COUNT(*)
        FROM courseoutcomesstudentoutcomes coso
        JOIN courseoutcomescontents coc ON coc.co_content_id = coso.co_content_id
        JOIN courseoutcomes co ON co.co_id = coc.co_id
        WHERE coso.so_content_id = ? AND co.program_id = ?
          AND COALESCE(co.co_is_archived, 0) = 1
    ");
    $activeMappings = $db->prepare("
        SELECT coso.coso_id
        FROM courseoutcomesstudentoutcomes coso
        JOIN courseoutcomescontents coc ON coc.co_content_id = coso.co_content_id
        JOIN courseoutcomes co ON co.co_id = coc.co_id
        WHERE coso.so_content_id = ? AND co.program_id = ?
          AND COALESCE(co.co_is_archived, 0) = 0
        FOR UPDATE
    ");
    $deleteAssessmentMapping = $db->prepare('DELETE FROM mapping WHERE coso_id = ?');
    $deleteAssociation = $db->prepare('DELETE FROM courseoutcomesstudentoutcomes WHERE coso_id = ?');
    $deleteContent = $db->prepare("
        DELETE FROM studentoutcomescontents
        WHERE so_content_id = ? AND so_id = ?
    ");
    $remainingUsage = $db->prepare("
        SELECT COUNT(*)
        FROM courseoutcomesstudentoutcomes
        WHERE so_content_id = ?
    ");
    foreach ($normalized as $outcome) {
        if (
            $outcome['id'] !== null
            && $existingTexts[$outcome['id']] !== $outcome['text']
        ) {
            $historyUsage->execute([$outcome['id'], $programId]);
            if ((int)$historyUsage->fetchColumn() > 0) {
                $db->rollBack();
                pdMappingError(
                    'This Student Outcome is used by a previous-year mapping and cannot be changed in this file.',
                    409,
                    'historical_outcome_locked'
                );
            }
        }
    }
    foreach ($removedIds as $removedId) {
        $historyUsage->execute([$removedId, $programId]);
        if ((int)$historyUsage->fetchColumn() > 0) {
            $db->rollBack();
            pdMappingError(
                'This Student Outcome is used by a previous-year mapping and cannot be changed in this file.',
                409,
                'historical_outcome_locked'
            );
        }
        $activeMappings->execute([$removedId, $programId]);
        foreach ($activeMappings->fetchAll(PDO::FETCH_COLUMN) as $cosoId) {
            $deleteAssessmentMapping->execute([(int)$cosoId]);
            $deleteAssociation->execute([(int)$cosoId]);
        }
        $remainingUsage->execute([$removedId]);
        if ((int)$remainingUsage->fetchColumn() > 0) {
            $db->rollBack();
            pdMappingError('This Student Outcome is still used by a mapping and cannot be removed.', 409);
        }
        $deleteContent->execute([$removedId, $versionId]);
    }

    $db->commit();
    return ['saved_count' => count($normalized)];
}

function pdMappingSave(PDO $db, $userId, array $body)
{
    $programId = pdMappingPositiveInt($body['program_id'] ?? null, 'program');
    $courseVersionId = pdMappingPositiveInt($body['course_outcome_version_id'] ?? null, 'Course Outcomes version');
    $studentVersionId = pdMappingPositiveInt($body['student_outcome_version_id'] ?? null, 'Student Outcomes version');
    $mappings = $body['mappings'] ?? null;
    if (!is_array($mappings) || count($mappings) > 150) {
        pdMappingError('Mapping rows must be provided (maximum 150).', 400);
    }

    $normalized = [];
    foreach ($mappings as $mapping) {
        if (!is_array($mapping)) {
            pdMappingError('Each mapping row must be an object.', 400);
        }
        $courseOutcomeId = pdMappingPositiveInt($mapping['co_content_id'] ?? null, 'Course Learning Outcome');
        if (array_key_exists($courseOutcomeId, $normalized)) {
            pdMappingError('Duplicate Course Learning Outcome rows are not allowed.', 400);
        }
        $studentOutcomeIds = $mapping['so_content_ids'] ?? null;
        if (!is_array($studentOutcomeIds)) {
            pdMappingError('Student Outcome selections must be a list.', 400);
        }
        $normalized[$courseOutcomeId] = [];
        foreach ($studentOutcomeIds as $studentOutcomeId) {
            $studentOutcomeId = pdMappingPositiveInt($studentOutcomeId, 'Student Outcome');
            if (isset($normalized[$courseOutcomeId][$studentOutcomeId])) {
                pdMappingError('Duplicate Student Outcome selections are not allowed.', 400);
            }
            $normalized[$courseOutcomeId][$studentOutcomeId] = true;
        }
    }

    $db->beginTransaction();
    if (!pdMappingRequireProgram($db, $userId, $programId, true)) {
        $db->rollBack();
        pdMappingError('This program is not assigned to your account.', 403);
    }
    pdMappingRequireNoPendingProposal($db, $programId);
    $courseVersion = pdMappingCurrentVersion($db, $programId, 'course', true);
    $studentVersion = pdMappingCurrentVersion($db, $programId, 'student', true);
    if (
        !$courseVersion || !$studentVersion
        || (int)$courseVersion['id'] !== $courseVersionId
        || (int)$studentVersion['id'] !== $studentVersionId
    ) {
        $db->rollBack();
        pdMappingError('The program outcomes changed. Reload the current version and try again.', 409);
    }

    $courseStmt = $db->prepare("
        SELECT co_content_id
        FROM courseoutcomescontents
        WHERE co_id = ?
        ORDER BY co_content_id
        FOR UPDATE
    ");
    $courseStmt->execute([$courseVersionId]);
    $courseIds = array_map('intval', $courseStmt->fetchAll(PDO::FETCH_COLUMN));
    $studentStmt = $db->prepare("
        SELECT soc.so_content_id, soc.so_content_text, so.so_id, so.so_version_number, so.so_is_archived
        FROM studentoutcomescontents soc
        JOIN studentoutcomes so ON so.so_id = soc.so_id
        WHERE so.program_id = ?
          AND (so.so_id = ? OR COALESCE(so.so_is_archived, 0) = 1)
        ORDER BY so.so_version_number DESC, soc.so_content_id
        FOR UPDATE
    ");
    $studentStmt->execute([$programId, $studentVersionId]);
    $availableOutcomes = [];
    $currentOutcomeByText = [];
    $currentStudentIds = [];
    foreach ($studentStmt->fetchAll(PDO::FETCH_ASSOC) as $outcome) {
        $outcomeId = (int)$outcome['so_content_id'];
        $outcome['so_id'] = (int)$outcome['so_id'];
        $availableOutcomes[$outcomeId] = $outcome;
        if ($outcome['so_id'] === $studentVersionId) {
            $currentStudentIds[] = $outcomeId;
            $text = (string)$outcome['so_content_text'];
            if (!array_key_exists($text, $currentOutcomeByText)) {
                $currentOutcomeByText[$text] = $outcomeId;
            }
        }
    }

    if (!$courseIds || !$availableOutcomes) {
        $db->rollBack();
        pdMappingError('Both Course Outcomes and Student Outcomes must contain entries before mapping.', 409);
    }
    if (array_diff($courseIds, array_keys($normalized)) || array_diff(array_keys($normalized), $courseIds)) {
        $db->rollBack();
        pdMappingError('Mapping rows do not match the program’s current Course Learning Outcomes.', 409);
    }
    foreach ($normalized as $selectedIds) {
        if (array_diff(array_keys($selectedIds), array_keys($availableOutcomes))) {
            $db->rollBack();
            pdMappingError('A selected Student Outcome is not part of this program’s current or previous versions.', 400);
        }
    }

    $insertCopy = $db->prepare("
        INSERT INTO studentoutcomescontents (so_id, so_content_text)
        VALUES (?, ?)
    ");
    $copiedHistoricalOutcomes = [];
    foreach ($normalized as $courseOutcomeId => $selectedIds) {
        $resolvedIds = [];
        foreach ($selectedIds as $selectedId => $_selected) {
            $selectedOutcome = $availableOutcomes[$selectedId];
            if ($selectedOutcome['so_id'] !== $studentVersionId) {
                if (!isset($copiedHistoricalOutcomes[$selectedId])) {
                    $text = (string)$selectedOutcome['so_content_text'];
                    if (array_key_exists($text, $currentOutcomeByText)) {
                        $copiedHistoricalOutcomes[$selectedId] = $currentOutcomeByText[$text];
                    } else {
                        $insertCopy->execute([$studentVersionId, $text]);
                        $copyId = (int)$db->lastInsertId();
                        $copiedHistoricalOutcomes[$selectedId] = $copyId;
                        $currentOutcomeByText[$text] = $copyId;
                        $availableOutcomes[$copyId] = [
                            'so_content_id' => $copyId,
                            'so_content_text' => $text,
                            'so_id' => $studentVersionId,
                            'so_version_number' => $studentVersion['version'],
                            'so_is_archived' => 0,
                        ];
                        $currentStudentIds[] = $copyId;
                    }
                }
                $selectedId = $copiedHistoricalOutcomes[$selectedId];
            }
            $resolvedIds[$selectedId] = true;
        }
        $normalized[$courseOutcomeId] = $resolvedIds;
    }

    $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
    $existingStmt = $db->prepare("
        SELECT coso.coso_id, coso.co_content_id, coso.so_content_id
        FROM courseoutcomesstudentoutcomes coso
        JOIN studentoutcomescontents soc ON soc.so_content_id = coso.so_content_id
        WHERE coso.co_content_id IN ($placeholders) AND soc.so_id = ?
        ORDER BY coso.coso_id
        FOR UPDATE
    ");
    $existingStmt->execute(array_merge($courseIds, [$studentVersionId]));
    $existing = $existingStmt->fetchAll(PDO::FETCH_ASSOC);
    $keptPairs = [];
    $deleteAssessmentMapping = $db->prepare('DELETE FROM mapping WHERE coso_id = ?');
    $deleteAssociation = $db->prepare('DELETE FROM courseoutcomesstudentoutcomes WHERE coso_id = ?');
    foreach ($existing as $row) {
        $courseOutcomeId = (int)$row['co_content_id'];
        $studentOutcomeId = (int)$row['so_content_id'];
        if (
            empty($normalized[$courseOutcomeId][$studentOutcomeId])
            || isset($keptPairs[$courseOutcomeId][$studentOutcomeId])
        ) {
            $deleteAssessmentMapping->execute([(int)$row['coso_id']]);
            $deleteAssociation->execute([(int)$row['coso_id']]);
            continue;
        }
        $keptPairs[$courseOutcomeId][$studentOutcomeId] = true;
    }

    $insertAssociation = $db->prepare("
        INSERT INTO courseoutcomesstudentoutcomes (so_content_id, co_content_id)
        VALUES (?, ?)
    ");
    foreach ($normalized as $courseOutcomeId => $selectedIds) {
        foreach ($selectedIds as $studentOutcomeId => $_selected) {
            if (empty($keptPairs[$courseOutcomeId][$studentOutcomeId])) {
                $insertAssociation->execute([(int)$studentOutcomeId, (int)$courseOutcomeId]);
            }
        }
    }

    $db->commit();
    return ['saved_count' => count($normalized), 'student_outcome_count' => count($currentStudentIds)];
}

function pdMappingSubmitFile(PDO $db, $userId, $programId, $versionId)
{
    $db->beginTransaction();
    if (!pdMappingRequireProgram($db, $userId, $programId, true)) {
        $db->rollBack();
        pdMappingError('This program is not assigned to your account.', 403);
    }
    pdMappingRequireNoPendingProposal($db, $programId);
    $versionStmt = $db->prepare("
        SELECT so_id
        FROM studentoutcomes
        WHERE so_id = ? AND program_id = ? AND COALESCE(so_is_archived, 0) = 0
        LIMIT 1
        FOR UPDATE
    ");
    $versionStmt->execute([$versionId, $programId]);
    if ($versionStmt->fetchColumn() === false) {
        $db->rollBack();
        pdMappingError('This mapping version is not ongoing or has already been submitted.', 409);
    }
    $countStmt = $db->prepare('SELECT COUNT(*) FROM studentoutcomescontents WHERE so_id = ?');
    $countStmt->execute([$versionId]);
    if ((int)$countStmt->fetchColumn() === 0) {
        $db->rollBack();
        pdMappingError('Add at least one Student Outcome before submitting this version.', 409);
    }
    $update = $db->prepare("
        UPDATE studentoutcomes
        SET so_is_archived = 1
        WHERE so_id = ? AND program_id = ? AND COALESCE(so_is_archived, 0) = 0
    ");
    $update->execute([$versionId, $programId]);
    if ($update->rowCount() !== 1) {
        $db->rollBack();
        pdMappingError('The mapping version changed before it could be submitted.', 409);
    }
    $db->commit();
    return ['submitted' => true];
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
        pdMappingError('This account is not an active program director.', 403);
    }

    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method === 'GET') {
        $action = (string)($_GET['action'] ?? 'initialize');
        if ($action === 'initialize') {
            $programStmt = $conn->prepare("
                SELECT DISTINCT p.program_id, p.program_name, s.school_name
                FROM programdirectors pd
                JOIN schoolusers pd_su ON pd_su.schooluser_id = pd.schooluser_id
                JOIN programs p ON p.program_id = pd.program_id
                LEFT JOIN schools s ON s.school_id = p.school_id
                WHERE pd_su.user_id = ?
                ORDER BY s.school_name, p.program_name
            ");
            $programStmt->execute([$userId]);
            $programs = array_map(static function ($program) use ($conn) {
                return pdMappingProgramData($conn, $program);
            }, $programStmt->fetchAll(PDO::FETCH_ASSOC));
            pdMappingRespond(['status' => 'success', 'programs' => $programs]);
        }
        if ($action === 'history') {
            $programId = pdMappingPositiveInt($_GET['program_id'] ?? null, 'program');
            $versionId = pdMappingPositiveInt($_GET['version_id'] ?? null, 'mapping version');
            pdMappingRespond([
                'status' => 'success',
                'data' => pdMappingHistory($conn, $userId, $programId, $versionId),
            ]);
        }
        pdMappingError('Unknown mapping request.', 400);
    }

    if ($method !== 'POST') {
        pdMappingError('Only GET and POST requests are supported.', 405);
    }
    $body = pdMappingBody();
    $action = (string)($body['action'] ?? '');
    if ($action === 'create_file') {
        $programId = pdMappingPositiveInt($body['program_id'] ?? null, 'program');
        pdMappingRespond([
            'status' => 'success',
            'data' => pdMappingCreateFile($conn, $userId, $programId),
        ], 201);
    }
    if ($action === 'save_student_outcomes') {
        pdMappingRespond([
            'status' => 'success',
            'data' => pdMappingSaveStudentOutcomes($conn, $userId, $body),
        ]);
    }
    if ($action === 'save_mapping') {
        pdMappingRespond([
            'status' => 'success',
            'data' => pdMappingSave($conn, $userId, $body),
        ]);
    }
    if ($action === 'submit_file') {
        $programId = pdMappingPositiveInt($body['program_id'] ?? null, 'program');
        $versionId = pdMappingPositiveInt($body['version_id'] ?? null, 'mapping version');
        pdMappingRespond([
            'status' => 'success',
            'data' => pdMappingSubmitFile($conn, $userId, $programId, $versionId),
        ]);
    }
    pdMappingError('Unknown mapping request.', 400);
} catch (Throwable $error) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('[PD mapping] ' . $error->getMessage());
    pdMappingError('The mapping request could not be completed. Please try again.', 500);
}
