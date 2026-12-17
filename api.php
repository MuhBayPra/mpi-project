<?php
/**
 * REST JSON API untuk MPI Berpikir Komputasional (Kelas X PPLG)
 * SMKS Bhakti Insani Bogor — Guru Pengampu: Suseno Khaidir, S.Kom
 */

declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

$action = $_GET['action'] ?? '';

if ($action === 'export_csv') {
    handleExportCsv();
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    switch ($action) {
        case 'ping':
            $pdo = getMpiPdo();
            $ver = $pdo->query('SELECT VERSION() AS v')->fetch();
            jsonResponse([
                'ok' => true,
                'database' => DB_NAME,
                'mysql_version' => $ver['v'] ?? 'unknown',
                'server_time' => date('Y-m-d H:i:s'),
            ]);
            break;

        case 'save_state':
            handleSaveState();
            break;

        case 'load_state':
            handleLoadState();
            break;

        case 'list_sessions':
            handleListSessions();
            break;

        case 'get_session_detail':
            handleGetSessionDetail();
            break;

        case 'delete_session':
            handleDeleteSession();
            break;

        default:
            jsonResponse(['ok' => false, 'error' => 'Action tidak dikenal.'], 400);
    }
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 500);
}

function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function readJsonBody(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function handleSaveState(): void {
    $data = readJsonBody();
    $sessionUuid = trim((string)($data['session_uuid'] ?? ''));
    if ($sessionUuid === '') {
        jsonResponse(['ok' => false, 'error' => 'session_uuid wajib diisi.'], 400);
    }

    $studentName = trim((string)($data['student_name'] ?? 'Peserta Didik X PPLG'));
    if ($studentName === '') {
        $studentName = 'Peserta Didik X PPLG';
    }
    $className = trim((string)($data['class_name'] ?? 'X PPLG 1'));
    $groupName = trim((string)($data['group_name'] ?? ''));
    $modeType = ($data['mode_type'] ?? 'individu') === 'kelompok' ? 'kelompok' : 'individu';
    $currentPage = trim((string)($data['current_page'] ?? 'beranda'));
    $progressPercent = max(0, min(100, (int)($data['progress_percent'] ?? 0)));
    $totalXp = max(0, (int)($data['total_xp'] ?? 0));

    $pdo = getMpiPdo();
    $pdo->beginTransaction();

    try {
        // 1. Upsert sesi utama
        $stmtSession = $pdo->prepare("
            INSERT INTO mpi_sessions
              (session_uuid, student_name, class_name, group_name, mode_type, current_page, progress_percent, total_xp)
            VALUES
              (:uuid, :sname, :cname, :gname, :mtype, :cpage, :prog, :xp)
            ON DUPLICATE KEY UPDATE
              student_name = VALUES(student_name),
              class_name = VALUES(class_name),
              group_name = VALUES(group_name),
              mode_type = VALUES(mode_type),
              current_page = VALUES(current_page),
              progress_percent = VALUES(progress_percent),
              total_xp = VALUES(total_xp),
              updated_at = CURRENT_TIMESTAMP
        ");
        $stmtSession->execute([
            ':uuid' => substr($sessionUuid, 0, 64),
            ':sname' => substr($studentName, 0, 150),
            ':cname' => substr($className, 0, 50),
            ':gname' => $groupName !== '' ? substr($groupName, 0, 100) : null,
            ':mtype' => $modeType,
            ':cpage' => substr($currentPage, 0, 60),
            ':prog' => $progressPercent,
            ':xp' => $totalXp,
        ]);

        $stmtGetId = $pdo->prepare('SELECT id FROM mpi_sessions WHERE session_uuid = :uuid LIMIT 1');
        $stmtGetId->execute([':uuid' => substr($sessionUuid, 0, 64)]);
        $sessionId = (int)$stmtGetId->fetchColumn();

        // 2. Upsert progres per misi
        if (!empty($data['missions']) && is_array($data['missions'])) {
            $stmtMission = $pdo->prepare("
                INSERT INTO mpi_mission_progress
                  (session_id, mission_code, is_completed, score, max_score, attempts, payload_json, completed_at)
                VALUES
                  (:sid, :mcode, :done, :score, :mscore, :att, :payload, :cat)
                ON DUPLICATE KEY UPDATE
                  is_completed = VALUES(is_completed),
                  score = VALUES(score),
                  max_score = VALUES(max_score),
                  attempts = VALUES(attempts),
                  payload_json = VALUES(payload_json),
                  completed_at = COALESCE(mpi_mission_progress.completed_at, VALUES(completed_at)),
                  updated_at = CURRENT_TIMESTAMP
            ");
            foreach ($data['missions'] as $mcode => $mval) {
                if (!is_array($mval)) continue;
                $isDone = !empty($mval['is_completed']) ? 1 : 0;
                $stmtMission->execute([
                    ':sid' => $sessionId,
                    ':mcode' => substr((string)$mcode, 0, 40),
                    ':done' => $isDone,
                    ':score' => (int)($mval['score'] ?? 0),
                    ':mscore' => (int)($mval['max_score'] ?? 0),
                    ':att' => max(0, (int)($mval['attempts'] ?? 0)),
                    ':payload' => isset($mval['payload']) ? json_encode($mval['payload'], JSON_UNESCAPED_UNICODE) : null,
                    ':cat' => $isDone ? date('Y-m-d H:i:s') : null,
                ]);
            }
        }

        // 3. Upsert badges
        if (!empty($data['badges']) && is_array($data['badges'])) {
            $stmtBadge = $pdo->prepare("
                INSERT IGNORE INTO mpi_badges (session_id, badge_code, badge_name)
                VALUES (:sid, :bcode, :bname)
            ");
            foreach ($data['badges'] as $badge) {
                if (!is_array($badge) || empty($badge['badge_code'])) continue;
                $stmtBadge->execute([
                    ':sid' => $sessionId,
                    ':bcode' => substr((string)$badge['badge_code'], 0, 50),
                    ':bname' => substr((string)($badge['badge_name'] ?? $badge['badge_code']), 0, 120),
                ]);
            }
        }

        // 4. Upsert proyek PjBL Misi 6
        if (!empty($data['pjbl']) && is_array($data['pjbl'])) {
            $p = $data['pjbl'];
            $stmtPjbl = $pdo->prepare("
                INSERT INTO mpi_pjbl_projects
                  (session_id, case_id, case_title, problem_statement, decomposition, pattern_recognition,
                   abstraction_important, abstraction_ignored, algorithm_steps, main_technique, technique_reason,
                   concepts_json, propositions_json, flowchart_checklist_json, trace_table_json, validation_passed)
                VALUES
                  (:sid, :cid, :ctitle, :prob, :decomp, :patt,
                   :absim, :absig, :algo, :tech, :treason,
                   :conc, :prop, :fcheck, :trace, :valid)
                ON DUPLICATE KEY UPDATE
                  case_id = VALUES(case_id),
                  case_title = VALUES(case_title),
                  problem_statement = VALUES(problem_statement),
                  decomposition = VALUES(decomposition),
                  pattern_recognition = VALUES(pattern_recognition),
                  abstraction_important = VALUES(abstraction_important),
                  abstraction_ignored = VALUES(abstraction_ignored),
                  algorithm_steps = VALUES(algorithm_steps),
                  main_technique = VALUES(main_technique),
                  technique_reason = VALUES(technique_reason),
                  concepts_json = VALUES(concepts_json),
                  propositions_json = VALUES(propositions_json),
                  flowchart_checklist_json = VALUES(flowchart_checklist_json),
                  trace_table_json = VALUES(trace_table_json),
                  validation_passed = VALUES(validation_passed),
                  updated_at = CURRENT_TIMESTAMP
            ");
            $stmtPjbl->execute([
                ':sid' => $sessionId,
                ':cid' => isset($p['case_id']) ? substr((string)$p['case_id'], 0, 60) : null,
                ':ctitle' => isset($p['case_title']) ? substr((string)$p['case_title'], 0, 200) : null,
                ':prob' => $p['problem_statement'] ?? null,
                ':decomp' => $p['decomposition'] ?? null,
                ':patt' => $p['pattern_recognition'] ?? null,
                ':absim' => $p['abstraction_important'] ?? null,
                ':absig' => $p['abstraction_ignored'] ?? null,
                ':algo' => $p['algorithm_steps'] ?? null,
                ':tech' => isset($p['main_technique']) ? substr((string)$p['main_technique'], 0, 100) : null,
                ':treason' => $p['technique_reason'] ?? null,
                ':conc' => isset($p['concepts']) ? json_encode($p['concepts'], JSON_UNESCAPED_UNICODE) : null,
                ':prop' => isset($p['propositions']) ? json_encode($p['propositions'], JSON_UNESCAPED_UNICODE) : null,
                ':fcheck' => isset($p['flowchart_checklist']) ? json_encode($p['flowchart_checklist'], JSON_UNESCAPED_UNICODE) : null,
                ':trace' => isset($p['trace_table']) ? json_encode($p['trace_table'], JSON_UNESCAPED_UNICODE) : null,
                ':valid' => !empty($p['validation_passed']) ? 1 : 0,
            ]);
        }

        // 5. Upsert Gallery Walk Misi 7
        if (!empty($data['gallery']) && is_array($data['gallery'])) {
            $g = $data['gallery'];
            $stmtGallery = $pdo->prepare("
                INSERT INTO mpi_gallery_feedback
                  (session_id, target_group, strength_1, strength_2, constructive_question, presenter_checklist_json)
                VALUES
                  (:sid, :tgrp, :s1, :s2, :cq, :pcheck)
                ON DUPLICATE KEY UPDATE
                  target_group = VALUES(target_group),
                  strength_1 = VALUES(strength_1),
                  strength_2 = VALUES(strength_2),
                  constructive_question = VALUES(constructive_question),
                  presenter_checklist_json = VALUES(presenter_checklist_json),
                  updated_at = CURRENT_TIMESTAMP
            ");
            $stmtGallery->execute([
                ':sid' => $sessionId,
                ':tgrp' => isset($g['target_group']) ? substr((string)$g['target_group'], 0, 120) : null,
                ':s1' => $g['strength_1'] ?? null,
                ':s2' => $g['strength_2'] ?? null,
                ':cq' => $g['constructive_question'] ?? null,
                ':pcheck' => isset($g['presenter_checklist']) ? json_encode($g['presenter_checklist'], JSON_UNESCAPED_UNICODE) : null,
            ]);
        }

        // 6. Simpan percobaan Kuis Akhir jika baru disubmit (record_quiz_attempt === true)
        if (!empty($data['quiz']) && is_array($data['quiz']) && !empty($data['quiz']['record_attempt'])) {
            $q = $data['quiz'];
            $stmtQuiz = $pdo->prepare("
                INSERT INTO mpi_quiz_attempts
                  (session_id, score, correct_count, total_questions, predicate, weak_indicators_json, answers_json)
                VALUES
                  (:sid, :score, :correct, :total, :pred, :weak, :ans)
            ");
            $stmtQuiz->execute([
                ':sid' => $sessionId,
                ':score' => (float)($q['score'] ?? 0),
                ':correct' => (int)($q['correct_count'] ?? 0),
                ':total' => (int)($q['total_questions'] ?? 15),
                ':pred' => substr((string)($q['predicate'] ?? 'PEJUANG LOGIKA'), 0, 60),
                ':weak' => isset($q['weak_indicators']) ? json_encode($q['weak_indicators'], JSON_UNESCAPED_UNICODE) : null,
                ':ans' => isset($q['answers']) ? json_encode($q['answers'], JSON_UNESCAPED_UNICODE) : null,
            ]);
            $attemptId = (int)$pdo->lastInsertId();

            if (!empty($q['item_details']) && is_array($q['item_details'])) {
                $stmtItem = $pdo->prepare("
                    INSERT INTO mpi_quiz_item_answers
                      (attempt_id, question_number, indicator_code, topic_name, selected_option, is_correct)
                    VALUES
                      (:aid, :qnum, :ind, :topic, :opt, :corr)
                ");
                foreach ($q['item_details'] as $item) {
                    if (!is_array($item)) continue;
                    $stmtItem->execute([
                        ':aid' => $attemptId,
                        ':qnum' => (int)($item['question_number'] ?? 0),
                        ':ind' => substr((string)($item['indicator_code'] ?? ''), 0, 50),
                        ':topic' => substr((string)($item['topic_name'] ?? ''), 0, 120),
                        ':opt' => isset($item['selected_option']) ? substr((string)$item['selected_option'], 0, 1) : null,
                        ':corr' => !empty($item['is_correct']) ? 1 : 0,
                    ]);
                }
            }
        }

        // 7. Upsert Refleksi Pembelajaran & KSE
        if (!empty($data['reflection']) && is_array($data['reflection'])) {
            $r = $data['reflection'];
            $stmtRef = $pdo->prepare("
                INSERT INTO mpi_reflections
                  (session_id, understanding_level, self_checks_json, learned_summary, confusion_and_strategy,
                   difference_attitude, appreciated_peer, new_perspective, reflection_3, reflection_2, reflection_1)
                VALUES
                  (:sid, :ulvl, :schecks, :lsum, :conf,
                   :diff, :peer, :persp, :r3, :r2, :r1)
                ON DUPLICATE KEY UPDATE
                  understanding_level = VALUES(understanding_level),
                  self_checks_json = VALUES(self_checks_json),
                  learned_summary = VALUES(learned_summary),
                  confusion_and_strategy = VALUES(confusion_and_strategy),
                  difference_attitude = VALUES(difference_attitude),
                  appreciated_peer = VALUES(appreciated_peer),
                  new_perspective = VALUES(new_perspective),
                  reflection_3 = VALUES(reflection_3),
                  reflection_2 = VALUES(reflection_2),
                  reflection_1 = VALUES(reflection_1),
                  updated_at = CURRENT_TIMESTAMP
            ");
            $stmtRef->execute([
                ':sid' => $sessionId,
                ':ulvl' => isset($r['understanding_level']) ? substr((string)$r['understanding_level'], 0, 40) : null,
                ':schecks' => isset($r['self_checks']) ? json_encode($r['self_checks'], JSON_UNESCAPED_UNICODE) : null,
                ':lsum' => $r['learned_summary'] ?? null,
                ':conf' => $r['confusion_and_strategy'] ?? null,
                ':diff' => $r['difference_attitude'] ?? null,
                ':peer' => $r['appreciated_peer'] ?? null,
                ':persp' => $r['new_perspective'] ?? null,
                ':r3' => $r['reflection_3'] ?? null,
                ':r2' => $r['reflection_2'] ?? null,
                ':r1' => $r['reflection_1'] ?? null,
            ]);
        }

        $pdo->commit();
        jsonResponse([
            'ok' => true,
            'session_id' => $sessionId,
            'synced_at' => date('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function handleLoadState(): void {
    $uuid = trim((string)($_GET['session_uuid'] ?? ''));
    if ($uuid === '') {
        jsonResponse(['ok' => false, 'error' => 'session_uuid wajib diisi.'], 400);
    }

    $pdo = getMpiPdo();
    $stmt = $pdo->prepare('SELECT * FROM mpi_sessions WHERE session_uuid = :uuid LIMIT 1');
    $stmt->execute([':uuid' => $uuid]);
    $session = $stmt->fetch();

    if (!$session) {
        jsonResponse(['ok' => true, 'found' => false]);
    }

    $sid = (int)$session['id'];
    $detail = fetchFullSessionData($pdo, $sid, $session);
    jsonResponse(['ok' => true, 'found' => true, 'data' => $detail]);
}

function handleListSessions(): void {
    $pdo = getMpiPdo();
    $rows = $pdo->query('SELECT * FROM v_student_summary ORDER BY updated_at DESC')->fetchAll();

    // Statistik butir soal kuis yang paling sering salah
    $itemStats = $pdo->query("
        SELECT
            question_number,
            indicator_code,
            topic_name,
            COUNT(*) AS total_answers,
            SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) AS correct_answers
        FROM mpi_quiz_item_answers
        GROUP BY question_number, indicator_code, topic_name
        ORDER BY question_number ASC
    ")->fetchAll();

    jsonResponse([
        'ok' => true,
        'sessions' => $rows,
        'item_stats' => $itemStats,
    ]);
}

function handleGetSessionDetail(): void {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['ok' => false, 'error' => 'ID sesi tidak valid.'], 400);
    }
    $pdo = getMpiPdo();
    $stmt = $pdo->prepare('SELECT * FROM mpi_sessions WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $session = $stmt->fetch();
    if (!$session) {
        jsonResponse(['ok' => false, 'error' => 'Data sesi tidak ditemukan.'], 404);
    }
    $detail = fetchFullSessionData($pdo, $id, $session);
    jsonResponse(['ok' => true, 'data' => $detail]);
}

function handleDeleteSession(): void {
    $body = readJsonBody();
    $id = (int)($body['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['ok' => false, 'error' => 'ID tidak valid.'], 400);
    }
    $pdo = getMpiPdo();
    $stmt = $pdo->prepare('DELETE FROM mpi_sessions WHERE id = :id');
    $stmt->execute([':id' => $id]);
    jsonResponse(['ok' => true, 'deleted' => $stmt->rowCount()]);
}

function fetchFullSessionData(PDO $pdo, int $sid, array $session): array {
    $stmtM = $pdo->prepare('SELECT * FROM mpi_mission_progress WHERE session_id = :sid');
    $stmtM->execute([':sid' => $sid]);
    $missions = [];
    foreach ($stmtM->fetchAll() as $row) {
        $row['payload'] = $row['payload_json'] ? json_decode($row['payload_json'], true) : null;
        unset($row['payload_json']);
        $missions[$row['mission_code']] = $row;
    }

    $stmtB = $pdo->prepare('SELECT badge_code, badge_name, earned_at FROM mpi_badges WHERE session_id = :sid ORDER BY earned_at ASC');
    $stmtB->execute([':sid' => $sid]);
    $badges = $stmtB->fetchAll();

    $stmtP = $pdo->prepare('SELECT * FROM mpi_pjbl_projects WHERE session_id = :sid LIMIT 1');
    $stmtP->execute([':sid' => $sid]);
    $pjbl = $stmtP->fetch() ?: null;
    if ($pjbl) {
        $pjbl['concepts'] = $pjbl['concepts_json'] ? json_decode($pjbl['concepts_json'], true) : [];
        $pjbl['propositions'] = $pjbl['propositions_json'] ? json_decode($pjbl['propositions_json'], true) : [];
        $pjbl['flowchart_checklist'] = $pjbl['flowchart_checklist_json'] ? json_decode($pjbl['flowchart_checklist_json'], true) : [];
        $pjbl['trace_table'] = $pjbl['trace_table_json'] ? json_decode($pjbl['trace_table_json'], true) : [];
    }

    $stmtG = $pdo->prepare('SELECT * FROM mpi_gallery_feedback WHERE session_id = :sid LIMIT 1');
    $stmtG->execute([':sid' => $sid]);
    $gallery = $stmtG->fetch() ?: null;
    if ($gallery) {
        $gallery['presenter_checklist'] = $gallery['presenter_checklist_json'] ? json_decode($gallery['presenter_checklist_json'], true) : [];
    }

    $stmtQ = $pdo->prepare('SELECT * FROM mpi_quiz_attempts WHERE session_id = :sid ORDER BY submitted_at DESC, id DESC');
    $stmtQ->execute([':sid' => $sid]);
    $quizAttempts = $stmtQ->fetchAll();
    foreach ($quizAttempts as &$qa) {
        $qa['weak_indicators'] = $qa['weak_indicators_json'] ? json_decode($qa['weak_indicators_json'], true) : [];
        $qa['answers'] = $qa['answers_json'] ? json_decode($qa['answers_json'], true) : [];
    }

    $stmtR = $pdo->prepare('SELECT * FROM mpi_reflections WHERE session_id = :sid LIMIT 1');
    $stmtR->execute([':sid' => $sid]);
    $reflection = $stmtR->fetch() ?: null;
    if ($reflection) {
        $reflection['self_checks'] = $reflection['self_checks_json'] ? json_decode($reflection['self_checks_json'], true) : [];
    }

    return [
        'session' => $session,
        'missions' => $missions,
        'badges' => $badges,
        'pjbl' => $pjbl,
        'gallery' => $gallery,
        'quiz_attempts' => $quizAttempts,
        'reflection' => $reflection,
    ];
}

function handleExportCsv(): void {
    $pdo = getMpiPdo();
    $rows = $pdo->query('SELECT * FROM v_student_summary ORDER BY class_name ASC, student_name ASC')->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap_mpi_xpplg_' . date('Ymd_His') . '.csv"');

    // UTF-8 BOM untuk Excel
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'ID',
        'Nama Siswa / Ketua',
        'Kelas',
        'Kelompok',
        'Mode',
        'Progres (%)',
        'Total XP',
        'Jumlah Badge',
        'Misi Selesai',
        'Skor Kuis Akhir',
        'Predikat Kuis',
        'Proyek PjBL Valid',
        'Tingkat Pemahaman Refleksi',
        'Terakhir Diperbarui',
    ]);

    foreach ($rows as $r) {
        fputcsv($out, [
            $r['session_id'],
            $r['student_name'],
            $r['class_name'],
            $r['group_name'] ?: '-',
            $r['mode_type'],
            $r['progress_percent'],
            $r['total_xp'],
            $r['total_badges'],
            $r['completed_missions'],
            $r['latest_quiz_score'] !== null ? $r['latest_quiz_score'] : '-',
            $r['latest_predicate'] ?: '-',
            $r['pjbl_validated'] ? 'Ya' : 'Belum',
            $r['reflection_mood'] ?: '-',
            $r['updated_at'],
        ]);
    }
    fclose($out);
}
