<?php

function mappingGovernanceCurrentVersion(PDO $db, $programId, $type, $lock = false)
{
    if ($type === 'course') {
        $query = "
            SELECT co_id AS id, co_version_number AS version
            FROM courseoutcomes
            WHERE program_id = ? AND COALESCE(co_is_archived, 0) = 0
            ORDER BY co_version_number DESC, co_id DESC
            LIMIT 1
        ";
    } elseif ($type === 'student') {
        $query = "
            SELECT so_id AS id, so_version_number AS version
            FROM studentoutcomes
            WHERE program_id = ? AND COALESCE(so_is_archived, 0) = 0
            ORDER BY so_version_number DESC, so_id DESC
            LIMIT 1
        ";
    } else {
        throw new InvalidArgumentException('Unsupported mapping version type.');
    }

    if ($lock) {
        $query .= ' FOR UPDATE';
    }
    $stmt = $db->prepare($query);
    $stmt->execute([(int)$programId]);
    $version = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$version) {
        return null;
    }

    return [
        'id' => (int)$version['id'],
        'version' => $version['version'] === null ? null : (int)$version['version'],
    ];
}

function mappingGovernanceSnapshot(PDO $db, $courseVersionId, $studentVersionId)
{
    $courseStmt = $db->prepare("
        SELECT co_content_id, co_content_text
        FROM courseoutcomescontents
        WHERE co_id = ?
        ORDER BY co_content_id
    ");
    $courseStmt->execute([(int)$courseVersionId]);
    $courseOutcomes = array_map(static function ($row) {
        return [
            'id' => (int)$row['co_content_id'],
            'text' => (string)$row['co_content_text'],
        ];
    }, $courseStmt->fetchAll(PDO::FETCH_ASSOC));

    $studentStmt = $db->prepare("
        SELECT so_content_id, so_content_text
        FROM studentoutcomescontents
        WHERE so_id = ?
        ORDER BY so_content_id
    ");
    $studentStmt->execute([(int)$studentVersionId]);
    $studentOutcomes = array_map(static function ($row) {
        return [
            'id' => (int)$row['so_content_id'],
            'text' => (string)$row['so_content_text'],
        ];
    }, $studentStmt->fetchAll(PDO::FETCH_ASSOC));

    $mappingStmt = $db->prepare("
        SELECT coso.co_content_id, coso.so_content_id
        FROM courseoutcomesstudentoutcomes coso
        JOIN courseoutcomescontents coc ON coc.co_content_id = coso.co_content_id
        JOIN studentoutcomescontents soc ON soc.so_content_id = coso.so_content_id
        WHERE coc.co_id = ? AND soc.so_id = ?
        ORDER BY coso.co_content_id, coso.so_content_id
    ");
    $mappingStmt->execute([(int)$courseVersionId, (int)$studentVersionId]);
    $mappings = array_map(static function ($row) {
        return [
            'co_id' => (int)$row['co_content_id'],
            'so_id' => (int)$row['so_content_id'],
        ];
    }, $mappingStmt->fetchAll(PDO::FETCH_ASSOC));

    return [
        'course_outcomes' => $courseOutcomes,
        'student_outcomes' => $studentOutcomes,
        'mappings' => $mappings,
    ];
}

function mappingGovernanceSnapshotHash(array $snapshot)
{
    $encoded = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($encoded === false) {
        throw new RuntimeException('Could not encode the current mapping snapshot.');
    }
    return hash('sha256', $encoded);
}

function mappingGovernanceMatrix(array $snapshot)
{
    $matrix = [];
    foreach ($snapshot['course_outcomes'] as $courseOutcome) {
        $matrix[$courseOutcome['id']] = [];
    }
    foreach ($snapshot['mappings'] as $mapping) {
        if (isset($matrix[$mapping['co_id']])) {
            $matrix[$mapping['co_id']][] = $mapping['so_id'];
        }
    }
    return $matrix;
}

function mappingGovernanceStoreProposal(
    PDO $db,
    $programId,
    $userId,
    $submissionRole,
    $courseVersionId,
    $studentVersionId,
    array $snapshot,
    array $normalized,
    $note,
    $internshipId = null,
    $supervisorId = null
) {
    if (!in_array($submissionRole, ['ip', 'io'], true)) {
        throw new InvalidArgumentException('Unsupported mapping proposal submitter role.');
    }
    if (
        ($submissionRole === 'ip' && ($internshipId === null || $supervisorId === null))
        || ($submissionRole === 'io' && ($internshipId !== null || $supervisorId !== null))
    ) {
        throw new InvalidArgumentException('Mapping proposal attribution does not match the submitter role.');
    }

    $insertProposal = $db->prepare("
        INSERT INTO mappingproposals
            (program_id, internship_id, supervisor_id, submitted_by_user_id, submission_role,
             base_so_id, base_co_id, base_snapshot_hash, proposal_status, proposal_note, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
    ");
    $insertProposal->execute([
        (int)$programId,
        $internshipId === null ? null : (int)$internshipId,
        $supervisorId === null ? null : (int)$supervisorId,
        (int)$userId,
        $submissionRole,
        (int)$studentVersionId,
        (int)$courseVersionId,
        mappingGovernanceSnapshotHash($snapshot),
        $note !== '' ? $note : null,
    ]);
    $proposalId = (int)$db->lastInsertId();

    $insertItem = $db->prepare("
        INSERT INTO mappingproposalitems (proposal_id, co_content_id, so_content_id)
        VALUES (?, ?, ?)
    ");
    $insertBaseItem = $db->prepare("
        INSERT INTO mappingproposalbaseitems (proposal_id, co_content_id, so_content_id)
        VALUES (?, ?, ?)
    ");
    $insertCourseSnapshot = $db->prepare("
        INSERT INTO mappingproposalcourseoutcomes (proposal_id, co_content_id, co_content_text)
        VALUES (?, ?, ?)
    ");
    $insertStudentSnapshot = $db->prepare("
        INSERT INTO mappingproposalstudentoutcomes (proposal_id, so_content_id, so_content_text)
        VALUES (?, ?, ?)
    ");
    foreach ($snapshot['course_outcomes'] as $courseOutcome) {
        $insertCourseSnapshot->execute([$proposalId, $courseOutcome['id'], $courseOutcome['text']]);
    }
    foreach ($snapshot['student_outcomes'] as $studentOutcome) {
        $insertStudentSnapshot->execute([$proposalId, $studentOutcome['id'], $studentOutcome['text']]);
    }
    foreach ($snapshot['mappings'] as $baseMapping) {
        $insertBaseItem->execute([$proposalId, $baseMapping['co_id'], $baseMapping['so_id']]);
    }
    foreach ($normalized as $courseId => $selectedStudentIds) {
        foreach (array_keys($selectedStudentIds) as $studentId) {
            $insertItem->execute([$proposalId, (int)$courseId, (int)$studentId]);
        }
    }

    return ['proposal_id' => $proposalId];
}

function mappingGovernancePromoteProposal(PDO $db, array $proposal, array $currentStudent, $userId)
{
    $previousVersionStmt = $db->prepare("
        SELECT so_id, so_version_number
        FROM studentoutcomes
        WHERE program_id = ?
        ORDER BY so_version_number DESC, so_id DESC
        LIMIT 1
        FOR UPDATE
    ");
    $previousVersionStmt->execute([(int)$proposal['program_id']]);
    $previousVersion = $previousVersionStmt->fetch(PDO::FETCH_ASSOC);
    $nextVersion = $previousVersion && $previousVersion['so_version_number'] !== null
        ? (int)$previousVersion['so_version_number'] + 1
        : 1;

    $insertVersion = $db->prepare("
        INSERT INTO studentoutcomes
            (program_id, so_version_number, so_version_comments, so_date_created, so_is_archived)
        VALUES (?, ?, ?, NOW(), 0)
    ");
    $insertVersion->execute([
        (int)$proposal['program_id'],
        $nextVersion,
        'Approved mapping proposal #' . (int)$proposal['proposal_id'],
    ]);
    $newStudentVersionId = (int)$db->lastInsertId();

    $outcomeStmt = $db->prepare("
        SELECT so_content_id, so_content_text
        FROM studentoutcomescontents
        WHERE so_id = ?
        ORDER BY so_content_id
        FOR UPDATE
    ");
    $outcomeStmt->execute([(int)$currentStudent['id']]);
    $newContentIds = [];
    $insertContent = $db->prepare("
        INSERT INTO studentoutcomescontents (so_id, so_content_text)
        VALUES (?, ?)
    ");
    foreach ($outcomeStmt->fetchAll(PDO::FETCH_ASSOC) as $outcome) {
        $insertContent->execute([$newStudentVersionId, $outcome['so_content_text']]);
        $newContentIds[(int)$outcome['so_content_id']] = (int)$db->lastInsertId();
    }

    $proposalItems = $db->prepare("
        SELECT co_content_id, so_content_id
        FROM mappingproposalitems
        WHERE proposal_id = ?
        ORDER BY co_content_id, so_content_id
    ");
    $proposalItems->execute([(int)$proposal['proposal_id']]);
    $currentAssociations = $db->prepare("
        SELECT coso.coso_id
        FROM courseoutcomesstudentoutcomes coso
        WHERE coso.co_content_id = ? AND coso.so_content_id = ?
        LIMIT 1
        FOR UPDATE
    ");
    $insertAssociation = $db->prepare("
        INSERT INTO courseoutcomesstudentoutcomes (so_content_id, co_content_id)
        VALUES (?, ?)
    ");
    $copyAssessmentMappings = $db->prepare("
        INSERT INTO mapping
            (coassessment_id, coso_id, map_version_number, map_version_comments, map_date_created, map_is_archived)
        SELECT coassessment_id, ?, map_version_number, map_version_comments, map_date_created, map_is_archived
        FROM mapping
        WHERE coso_id = ?
    ");
    foreach ($proposalItems->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $oldSoContentId = (int)$item['so_content_id'];
        if (!isset($newContentIds[$oldSoContentId])) {
            throw new RuntimeException('A proposal outcome no longer belongs to its source version.');
        }
        $insertAssociation->execute([
            $newContentIds[$oldSoContentId],
            (int)$item['co_content_id'],
        ]);
        $newAssociationId = (int)$db->lastInsertId();

        $currentAssociations->execute([(int)$item['co_content_id'], $oldSoContentId]);
        $oldAssociationId = $currentAssociations->fetchColumn();
        if ($oldAssociationId !== false) {
            $copyAssessmentMappings->execute([$newAssociationId, (int)$oldAssociationId]);
        }
    }

    $archive = $db->prepare("
        UPDATE studentoutcomes
        SET so_is_archived = 1
        WHERE program_id = ? AND COALESCE(so_is_archived, 0) = 0 AND so_id <> ?
    ");
    $archive->execute([(int)$proposal['program_id'], $newStudentVersionId]);

    $assignments = $db->prepare("
        INSERT INTO internshipmappingversions
            (internship_id, so_id, proposal_id, assigned_by_user_id, assigned_at)
        SELECT ip.internship_id, ?, ?, ?, NOW()
        FROM internships ip
        JOIN interns i ON i.intern_id = ip.intern_id
        WHERE i.program_id = ?
          AND (ip.internship_date_ended IS NULL OR ip.internship_date_ended >= CURRENT_DATE)
    ");
    $assignments->execute([
        $newStudentVersionId,
        (int)$proposal['proposal_id'],
        (int)$userId,
        (int)$proposal['program_id'],
    ]);
    $updatedInternshipCount = $assignments->rowCount();

    return [
        'so_id' => $newStudentVersionId,
        'version' => $nextVersion,
        'updated_internship_count' => $updatedInternshipCount,
    ];
}
