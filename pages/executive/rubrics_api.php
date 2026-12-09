<?php
require_once __DIR__ . '/auth.php';
$userId = requireExecutiveDirector(true);

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../../utilities/database/database.php';
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function exdRubricsRespond($payload, $status = 200)
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    exdRubricsRespond(['status' => 'error', 'message' => 'Only GET requests are supported.'], 405);
}

try {
    $roleStmt = $conn->prepare("
        SELECT user_role
        FROM users
        WHERE user_id = ? AND COALESCE(user_is_archived, 0) = 0
        LIMIT 1
    ");
    $roleStmt->execute([$userId]);
    $databaseRole = strtolower(trim((string)$roleStmt->fetchColumn()));
    if (!in_array($databaseRole, ['executive', 'executive director'], true)) {
        exdRubricsRespond(['status' => 'error', 'message' => 'This account is not an active executive director.'], 403);
    }

    $scopeStmt = $conn->prepare("
        SELECT DISTINCT ed.school_id
        FROM executivedirectors ed
        JOIN schoolusers su ON su.schooluser_id = ed.schooluser_id
        WHERE su.user_id = ? AND ed.school_id IS NOT NULL
        ORDER BY ed.school_id
    ");
    $scopeStmt->execute([$userId]);
    $schoolIds = array_values(array_unique(array_filter(
        array_map('intval', $scopeStmt->fetchAll(PDO::FETCH_COLUMN)),
        static function ($schoolId) {
            return $schoolId > 0;
        }
    )));
    if (!$schoolIds) {
        exdRubricsRespond([
            'status' => 'error',
            'message' => 'No school is assigned to this executive director account. Contact the Internship Officer.',
        ], 403);
    }

    $schoolPlaceholders = implode(', ', array_fill(0, count($schoolIds), '?'));
    $programStmt = $conn->prepare("
        SELECT
            program.program_id,
            program.program_name,
            student_outcome.so_id AS student_outcome_id,
            student_outcome.so_version_number AS student_outcome_version,
            course_outcome.co_id AS course_outcome_id,
            course_outcome.co_version_number AS course_outcome_version
        FROM programs program
        LEFT JOIN studentoutcomes student_outcome
            ON student_outcome.so_id = (
                SELECT candidate.so_id
                FROM studentoutcomes candidate
                WHERE candidate.program_id = program.program_id
                  AND COALESCE(candidate.so_is_archived, 0) = 0
                ORDER BY candidate.so_version_number DESC, candidate.so_id DESC
                LIMIT 1
            )
        LEFT JOIN courseoutcomes course_outcome
            ON course_outcome.co_id = (
                SELECT candidate.co_id
                FROM courseoutcomes candidate
                WHERE candidate.program_id = program.program_id
                  AND COALESCE(candidate.co_is_archived, 0) = 0
                ORDER BY candidate.co_version_number DESC, candidate.co_id DESC
                LIMIT 1
            )
        WHERE program.school_id IN ($schoolPlaceholders)
        ORDER BY program.program_name, program.program_id
    ");
    $programStmt->execute($schoolIds);
    $programs = [];
    $programIndexes = [];
    $studentOutcomeVersionIds = [];
    $courseOutcomeVersionIds = [];
    foreach ($programStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $programId = (int)$row['program_id'];
        $studentOutcomeId = $row['student_outcome_id'] === null ? null : (int)$row['student_outcome_id'];
        $courseOutcomeId = $row['course_outcome_id'] === null ? null : (int)$row['course_outcome_id'];
        $programIndexes[$programId] = count($programs);
        $programs[] = [
            'program_id' => $programId,
            'program_name' => trim((string)$row['program_name']) ?: 'Unnamed program',
            'student_outcome_version' => $row['student_outcome_version'] === null
                ? null
                : (int)$row['student_outcome_version'],
            'course_outcome_version' => $row['course_outcome_version'] === null
                ? null
                : (int)$row['course_outcome_version'],
            'student_outcomes' => [],
            'course_outcomes' => [],
        ];
        if ($studentOutcomeId !== null) {
            $studentOutcomeVersionIds[$programId] = $studentOutcomeId;
        }
        if ($courseOutcomeId !== null) {
            $courseOutcomeVersionIds[$programId] = $courseOutcomeId;
        }
    }

    if ($studentOutcomeVersionIds) {
        $versionIds = array_values($studentOutcomeVersionIds);
        $versionPlaceholders = implode(', ', array_fill(0, count($versionIds), '?'));
        $studentStmt = $conn->prepare("
            SELECT outcome.so_id, content.so_content_text
            FROM studentoutcomescontents content
            JOIN studentoutcomes outcome ON outcome.so_id = content.so_id
            WHERE outcome.so_id IN ($versionPlaceholders)
            ORDER BY outcome.program_id, content.so_content_id
        ");
        $studentStmt->execute($versionIds);
        $studentOutcomeProgramStmt = $conn->prepare("
            SELECT so_id, program_id
            FROM studentoutcomes
            WHERE so_id IN ($versionPlaceholders)
        ");
        $studentOutcomeProgramStmt->execute($versionIds);
        $studentProgramByVersion = [];
        foreach ($studentOutcomeProgramStmt->fetchAll(PDO::FETCH_ASSOC) as $version) {
            $studentProgramByVersion[(int)$version['so_id']] = (int)$version['program_id'];
        }
        foreach ($studentStmt->fetchAll(PDO::FETCH_ASSOC) as $outcome) {
            $versionId = (int)$outcome['so_id'];
            $programId = $studentProgramByVersion[$versionId] ?? 0;
            if (isset($programIndexes[$programId])) {
                $programs[$programIndexes[$programId]]['student_outcomes'][] = [
                    'text' => (string)($outcome['so_content_text'] ?? ''),
                ];
            }
        }
    }

    if ($courseOutcomeVersionIds) {
        $versionIds = array_values($courseOutcomeVersionIds);
        $versionPlaceholders = implode(', ', array_fill(0, count($versionIds), '?'));
        $courseStmt = $conn->prepare("
            SELECT content.co_content_id, content.co_id, content.co_content_text
            FROM courseoutcomescontents content
            WHERE content.co_id IN ($versionPlaceholders)
            ORDER BY content.co_id, content.co_content_id
        ");
        $courseStmt->execute($versionIds);
        $courseOutcomeIndexes = [];
        foreach ($courseStmt->fetchAll(PDO::FETCH_ASSOC) as $outcome) {
            $courseOutcomeId = (int)$outcome['co_id'];
            $programId = array_search($courseOutcomeId, $courseOutcomeVersionIds, true);
            if ($programId === false || !isset($programIndexes[$programId])) {
                continue;
            }
            $contentId = (int)$outcome['co_content_id'];
            $courseOutcomeIndexes[$contentId] = [
                'program_index' => $programIndexes[$programId],
                'outcome_index' => count($programs[$programIndexes[$programId]]['course_outcomes']),
            ];
            $programs[$programIndexes[$programId]]['course_outcomes'][] = [
                'text' => (string)($outcome['co_content_text'] ?? ''),
                'student_outcomes' => [],
                'assessment_criteria' => [],
            ];
        }

        if ($courseOutcomeIndexes) {
            $contentIds = array_keys($courseOutcomeIndexes);
            $contentPlaceholders = implode(', ', array_fill(0, count($contentIds), '?'));
            if ($studentOutcomeVersionIds) {
                $studentVersionIds = array_values($studentOutcomeVersionIds);
                $studentPlaceholders = implode(', ', array_fill(0, count($studentVersionIds), '?'));
                $mappingStmt = $conn->prepare("
                    SELECT course_content.co_content_id, student_content.so_content_text
                    FROM courseoutcomesstudentoutcomes outcome_mapping
                    JOIN courseoutcomescontents course_content
                        ON course_content.co_content_id = outcome_mapping.co_content_id
                    JOIN courseoutcomes course_outcome
                        ON course_outcome.co_id = course_content.co_id
                    JOIN studentoutcomescontents student_content
                        ON student_content.so_content_id = outcome_mapping.so_content_id
                    JOIN studentoutcomes student_outcome
                        ON student_outcome.so_id = student_content.so_id
                       AND student_outcome.program_id = course_outcome.program_id
                    WHERE course_content.co_content_id IN ($contentPlaceholders)
                      AND student_outcome.so_id IN ($studentPlaceholders)
                    ORDER BY course_content.co_content_id, student_content.so_content_id
                ");
                $mappingStmt->execute(array_merge($contentIds, $studentVersionIds));
                foreach ($mappingStmt->fetchAll(PDO::FETCH_ASSOC) as $mapping) {
                    $contentId = (int)$mapping['co_content_id'];
                    if (!isset($courseOutcomeIndexes[$contentId])) {
                        continue;
                    }
                    $index = $courseOutcomeIndexes[$contentId];
                    $target = &$programs[$index['program_index']]['course_outcomes'][$index['outcome_index']]['student_outcomes'];
                    $text = trim((string)($mapping['so_content_text'] ?? ''));
                    if ($text !== '' && !in_array($text, $target, true)) {
                        $target[] = $text;
                    }
                    unset($target);
                }
            }

            $criteriaStmt = $conn->prepare("
                SELECT course_assessment.co_content_id, TRIM(assessment_content.ass_content_question) AS question
                FROM courseoutcomesassessments course_assessment
                JOIN assessmentcontents assessment_content
                    ON assessment_content.assessment_content_id = course_assessment.assessment_content_id
                JOIN assessments assessment
                    ON assessment.assessment_id = assessment_content.assessment_id
                WHERE course_assessment.co_content_id IN ($contentPlaceholders)
                  AND COALESCE(assessment.ass_is_archived, 0) = 0
                  AND TRIM(COALESCE(assessment_content.ass_content_question, '')) <> ''
                ORDER BY course_assessment.co_content_id,
                         assessment_content.ass_content_order,
                         assessment_content.assessment_content_id
            ");
            $criteriaStmt->execute($contentIds);
            foreach ($criteriaStmt->fetchAll(PDO::FETCH_ASSOC) as $criterion) {
                $contentId = (int)$criterion['co_content_id'];
                if (!isset($courseOutcomeIndexes[$contentId])) {
                    continue;
                }
                $index = $courseOutcomeIndexes[$contentId];
                $target = &$programs[$index['program_index']]['course_outcomes'][$index['outcome_index']]['assessment_criteria'];
                $question = trim((string)$criterion['question']);
                if ($question !== '' && !in_array($question, $target, true)) {
                    $target[] = $question;
                }
                unset($target);
            }
        }
    }

    exdRubricsRespond(['status' => 'success', 'data' => ['programs' => $programs]]);
} catch (PDOException $error) {
    error_log('Executive Director rubrics API error: ' . $error->getMessage());
    exdRubricsRespond(['status' => 'error', 'message' => 'Rubric data could not be loaded.'], 500);
}
