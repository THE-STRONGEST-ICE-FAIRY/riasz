<?php
require '../../utilities/database/database.php';
header("Content-Type: application/json");

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function rjson($d) { echo json_encode($d); exit; }

try {
    if ($method === 'GET') {
        if ($action === 'assessments') {
            $stmt = $conn->query("
                SELECT a.assessment_id, a.io_id, a.ass_version_number, a.ass_version_comments,
                       a.ass_date_created, a.ass_is_archived,
                       COUNT(DISTINCT ac.assessment_content_id) AS content_count
                FROM assessments a
                LEFT JOIN assessmentcontents ac ON ac.assessment_id = a.assessment_id
                GROUP BY a.assessment_id
                ORDER BY a.ass_is_archived ASC, a.ass_date_created DESC
            ");
            rjson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }

        if ($action === 'assessment') {
            $id = $_GET['id'] ?? null;
            if (!$id) rjson(['success' => false, 'message' => 'Missing id']);
            $stmt = $conn->prepare("SELECT * FROM assessments WHERE assessment_id = ?");
            $stmt->execute([$id]);
            $a = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$a) rjson(['success' => false, 'message' => 'Not found']);
            $stmt = $conn->prepare("SELECT assessment_content_id, ass_content_question FROM assessmentcontents WHERE assessment_id = ? ORDER BY assessment_content_id");
            $stmt->execute([$id]);
            $a['contents'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            rjson(['success' => true, 'data' => $a]);
        }

        if ($action === 'course_outcomes') {
            $stmt = $conn->query("
                SELECT co.co_id, co.io_id, co.co_version_number, co.co_version_comments,
                       co.co_date_created, co.co_is_archived,
                       COUNT(DISTINCT coc.co_content_id) AS content_count
                FROM courseoutcomes co
                LEFT JOIN courseoutcomescontents coc ON coc.co_id = co.co_id
                GROUP BY co.co_id
                ORDER BY co.co_is_archived ASC, co.co_date_created DESC
            ");
            rjson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }

        if ($action === 'course_outcome') {
            $id = $_GET['id'] ?? null;
            if (!$id) rjson(['success' => false, 'message' => 'Missing id']);
            $stmt = $conn->prepare("SELECT * FROM courseoutcomes WHERE co_id = ?");
            $stmt->execute([$id]);
            $co = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$co) rjson(['success' => false, 'message' => 'Not found']);
            $stmt = $conn->prepare("SELECT co_content_id, co_content_text FROM courseoutcomescontents WHERE co_id = ? ORDER BY co_content_id");
            $stmt->execute([$id]);
            $co['contents'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            rjson(['success' => true, 'data' => $co]);
        }

        if ($action === 'student_outcomes') {
            $programId = $_GET['program_id'] ?? null;
            $sql = "SELECT so.so_id, so.program_id, so.so_version_number, so.so_version_comments,
                           so.so_date_created, so.so_is_archived,
                           p.program_name, s.school_name,
                           COUNT(DISTINCT soc.so_content_id) AS content_count
                    FROM studentoutcomes so
                    LEFT JOIN programs p ON so.program_id = p.program_id
                    LEFT JOIN schools s ON p.school_id = s.school_id
                    LEFT JOIN studentoutcomescontents soc ON soc.so_id = so.so_id
                    " . ($programId ? "WHERE so.program_id = ?" : "") . "
                    GROUP BY so.so_id
                    ORDER BY so.so_is_archived ASC, so.so_date_created DESC";
            $stmt = $conn->prepare($sql);
            $stmt->execute($programId ? [$programId] : []);
            rjson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }

        if ($action === 'student_outcome') {
            $id = $_GET['id'] ?? null;
            if (!$id) rjson(['success' => false, 'message' => 'Missing id']);
            $stmt = $conn->prepare("SELECT * FROM studentoutcomes WHERE so_id = ?");
            $stmt->execute([$id]);
            $so = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$so) rjson(['success' => false, 'message' => 'Not found']);
            $stmt = $conn->prepare("SELECT so_content_id, so_content_text FROM studentoutcomescontents WHERE so_id = ? ORDER BY so_content_id");
            $stmt->execute([$id]);
            $so['contents'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            rjson(['success' => true, 'data' => $so]);
        }

        if ($action === 'mappings') {
            $programId = $_GET['program_id'] ?? null;
            $sql = "
                SELECT m.mapping_id, m.map_version_number, m.map_version_comments,
                       m.map_date_created, m.map_is_archived,
                       coa.coassessment_id, coa.co_content_id, coa.assessment_content_id,
                       coso.coso_id, coso.so_content_id,
                       coc.co_content_text, ac.ass_content_question, soc.so_content_text,
                       co.co_id, co.co_version_number,
                       a.assessment_id, a.ass_version_number,
                       so.so_id, so.program_id, p.program_name
                FROM mapping m
                JOIN courseoutcomesassessments coa ON m.coassessment_id = coa.coassessment_id
                JOIN courseoutcomesstudentoutcomes coso ON m.coso_id = coso.coso_id
                JOIN courseoutcomescontents coc ON coa.co_content_id = coc.co_content_id
                JOIN assessmentcontents ac ON coa.assessment_content_id = ac.assessment_content_id
                JOIN studentoutcomescontents soc ON coso.so_content_id = soc.so_content_id
                JOIN courseoutcomes co ON coc.co_id = co.co_id
                JOIN assessments a ON ac.assessment_id = a.assessment_id
                JOIN studentoutcomes so ON soc.so_id = so.so_id
                LEFT JOIN programs p ON so.program_id = p.program_id
                " . ($programId ? "WHERE so.program_id = ?" : "") . "
                ORDER BY m.map_date_created DESC
            ";
            $stmt = $conn->prepare($sql);
            $stmt->execute($programId ? [$programId] : []);
            rjson(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }

        rjson(['success' => false, 'message' => 'Unknown action']);
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents("php://input"), true);

        if ($action === 'save_assessment') {
            $conn->beginTransaction();
            try {
                $id = $input['assessment_id'] ?? null;
                $version = (int)($input['version_number'] ?? 1);
                $comments = $input['version_comments'] ?? null;
                $contents = $input['contents'] ?? [];

                if ($id) {
                    $stmt = $conn->prepare("UPDATE assessments SET ass_version_number = ?, ass_version_comments = ? WHERE assessment_id = ?");
                    $stmt->execute([$version, $comments, $id]);
                } else {
                    $stmt = $conn->prepare("INSERT INTO assessments (io_id, ass_version_number, ass_version_comments, ass_date_created, ass_is_archived) VALUES (NULL, ?, ?, NOW(), 0)");
                    $stmt->execute([$version, $comments]);
                    $id = $conn->lastInsertId();
                }

                $stmt = $conn->prepare("SELECT assessment_content_id FROM assessmentcontents WHERE assessment_id = ?");
                $stmt->execute([$id]);
                $existingIds = array_map('intval', array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'assessment_content_id'));

                $incomingIds = [];
                foreach ($contents as $c) {
                    $text = trim((string)($c['text'] ?? ''));
                    if ($text === '') continue;
                    $contentId = isset($c['id']) && $c['id'] ? (int)$c['id'] : null;
                    if ($contentId) {
                        $stmt = $conn->prepare("UPDATE assessmentcontents SET ass_content_question = ? WHERE assessment_content_id = ? AND assessment_id = ?");
                        $stmt->execute([$text, $contentId, $id]);
                        $incomingIds[] = $contentId;
                    } else {
                        $stmt = $conn->prepare("INSERT INTO assessmentcontents (assessment_id, ass_content_question) VALUES (?, ?)");
                        $stmt->execute([$id, $text]);
                        $incomingIds[] = (int)$conn->lastInsertId();
                    }
                }

                $warnings = [];
                $toDelete = array_diff($existingIds, $incomingIds);
                foreach ($toDelete as $delId) {
                    try {
                        $stmt = $conn->prepare("DELETE FROM assessmentcontents WHERE assessment_content_id = ?");
                        $stmt->execute([$delId]);
                    } catch (PDOException $e) {
                        $warnings[] = "Question #$delId could not be deleted because it is still mapped to a Course Outcome. Remove the mapping first.";
                    }
                }

                $conn->commit();
                rjson(['success' => true, 'assessment_id' => $id, 'warnings' => $warnings]);
            } catch (Exception $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                rjson(['success' => false, 'message' => $e->getMessage()]);
            }
        }

        if ($action === 'archive_assessment') {
            $id = $input['assessment_id'] ?? null;
            $archive = !empty($input['archived']) ? 1 : 0;
            if (!$id) rjson(['success' => false, 'message' => 'Missing id']);
            $stmt = $conn->prepare("UPDATE assessments SET ass_is_archived = ? WHERE assessment_id = ?");
            $stmt->execute([$archive, $id]);
            rjson(['success' => true]);
        }

        if ($action === 'save_course_outcome') {
            $conn->beginTransaction();
            try {
                $id = $input['co_id'] ?? null;
                $version = (int)($input['version_number'] ?? 1);
                $comments = $input['version_comments'] ?? null;
                $contents = $input['contents'] ?? [];

                if ($id) {
                    $stmt = $conn->prepare("UPDATE courseoutcomes SET co_version_number = ?, co_version_comments = ? WHERE co_id = ?");
                    $stmt->execute([$version, $comments, $id]);
                } else {
                    $stmt = $conn->prepare("INSERT INTO courseoutcomes (io_id, co_version_number, co_version_comments, co_date_created, co_is_archived) VALUES (NULL, ?, ?, NOW(), 0)");
                    $stmt->execute([$version, $comments]);
                    $id = $conn->lastInsertId();
                }

                $stmt = $conn->prepare("SELECT co_content_id FROM courseoutcomescontents WHERE co_id = ?");
                $stmt->execute([$id]);
                $existingIds = array_map('intval', array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'co_content_id'));

                $incomingIds = [];
                foreach ($contents as $c) {
                    $text = trim((string)($c['text'] ?? ''));
                    if ($text === '') continue;
                    $contentId = isset($c['id']) && $c['id'] ? (int)$c['id'] : null;
                    if ($contentId) {
                        $stmt = $conn->prepare("UPDATE courseoutcomescontents SET co_content_text = ? WHERE co_content_id = ? AND co_id = ?");
                        $stmt->execute([$text, $contentId, $id]);
                        $incomingIds[] = $contentId;
                    } else {
                        $stmt = $conn->prepare("INSERT INTO courseoutcomescontents (co_id, co_content_text) VALUES (?, ?)");
                        $stmt->execute([$id, $text]);
                        $incomingIds[] = (int)$conn->lastInsertId();
                    }
                }

                $warnings = [];
                $toDelete = array_diff($existingIds, $incomingIds);
                foreach ($toDelete as $delId) {
                    try {
                        $stmt = $conn->prepare("DELETE FROM courseoutcomescontents WHERE co_content_id = ?");
                        $stmt->execute([$delId]);
                    } catch (PDOException $e) {
                        $warnings[] = "CO item #$delId could not be deleted because it is used in a mapping.";
                    }
                }

                $conn->commit();
                rjson(['success' => true, 'co_id' => $id, 'warnings' => $warnings]);
            } catch (Exception $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                rjson(['success' => false, 'message' => $e->getMessage()]);
            }
        }

        if ($action === 'archive_course_outcome') {
            $id = $input['co_id'] ?? null;
            $archive = !empty($input['archived']) ? 1 : 0;
            if (!$id) rjson(['success' => false, 'message' => 'Missing id']);
            $stmt = $conn->prepare("UPDATE courseoutcomes SET co_is_archived = ? WHERE co_id = ?");
            $stmt->execute([$archive, $id]);
            rjson(['success' => true]);
        }

        if ($action === 'save_mapping') {
            $conn->beginTransaction();
            try {
                $coContentId = $input['co_content_id'] ?? null;
                $assessmentContentId = $input['assessment_content_id'] ?? null;
                $soContentId = $input['so_content_id'] ?? null;
                $version = (int)($input['version_number'] ?? 1);
                $comments = $input['version_comments'] ?? null;

                if (!$coContentId || !$assessmentContentId || !$soContentId) {
                    throw new Exception('Please pick an assessment question, a course outcome and a student outcome.');
                }

                $stmt = $conn->prepare("SELECT coassessment_id FROM courseoutcomesassessments WHERE co_content_id = ? AND assessment_content_id = ?");
                $stmt->execute([$coContentId, $assessmentContentId]);
                $coa = $stmt->fetchColumn();
                if (!$coa) {
                    $stmt = $conn->prepare("INSERT INTO courseoutcomesassessments (co_content_id, assessment_content_id) VALUES (?, ?)");
                    $stmt->execute([$coContentId, $assessmentContentId]);
                    $coa = $conn->lastInsertId();
                }

                $stmt = $conn->prepare("SELECT coso_id FROM courseoutcomesstudentoutcomes WHERE co_content_id = ? AND so_content_id = ?");
                $stmt->execute([$coContentId, $soContentId]);
                $coso = $stmt->fetchColumn();
                if (!$coso) {
                    $stmt = $conn->prepare("INSERT INTO courseoutcomesstudentoutcomes (co_content_id, so_content_id) VALUES (?, ?)");
                    $stmt->execute([$coContentId, $soContentId]);
                    $coso = $conn->lastInsertId();
                }

                $stmt = $conn->prepare("INSERT INTO mapping (coassessment_id, coso_id, map_version_number, map_version_comments, map_date_created, map_is_archived) VALUES (?, ?, ?, ?, NOW(), 0)");
                $stmt->execute([$coa, $coso, $version, $comments]);
                $mappingId = $conn->lastInsertId();

                $conn->commit();
                rjson(['success' => true, 'mapping_id' => $mappingId]);
            } catch (Exception $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                rjson(['success' => false, 'message' => $e->getMessage()]);
            }
        }

        if ($action === 'delete_mapping') {
            $id = $input['mapping_id'] ?? null;
            if (!$id) rjson(['success' => false, 'message' => 'Missing id']);
            $conn->beginTransaction();
            try {
                $stmt = $conn->prepare("SELECT coassessment_id, coso_id FROM mapping WHERE mapping_id = ?");
                $stmt->execute([$id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$row) { $conn->rollBack(); rjson(['success' => false, 'message' => 'Mapping not found']); }

                $stmt = $conn->prepare("DELETE FROM mapping WHERE mapping_id = ?");
                $stmt->execute([$id]);

                $stmt = $conn->prepare("SELECT COUNT(*) FROM mapping WHERE coassessment_id = ?");
                $stmt->execute([$row['coassessment_id']]);
                if ((int)$stmt->fetchColumn() === 0) {
                    $conn->prepare("DELETE FROM courseoutcomesassessments WHERE coassessment_id = ?")->execute([$row['coassessment_id']]);
                }

                $stmt = $conn->prepare("SELECT COUNT(*) FROM mapping WHERE coso_id = ?");
                $stmt->execute([$row['coso_id']]);
                if ((int)$stmt->fetchColumn() === 0) {
                    $conn->prepare("DELETE FROM courseoutcomesstudentoutcomes WHERE coso_id = ?")->execute([$row['coso_id']]);
                }

                $conn->commit();
                rjson(['success' => true]);
            } catch (Exception $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                rjson(['success' => false, 'message' => $e->getMessage()]);
            }
        }

        rjson(['success' => false, 'message' => 'Unknown action']);
    }
} catch (Exception $e) {
    rjson(['success' => false, 'message' => $e->getMessage()]);
}