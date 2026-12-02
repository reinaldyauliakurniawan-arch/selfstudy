<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/grading.php';
require_once APP_DIR . '/lib/scoring.php';

const DEADLINE_GRACE = 10; // seconds accepted after deadline_at (PRD 6.7)

/** Published tests a student can see (PRD 10.1). Returns SQL condition on alias t + params. */
function student_test_scope(int $studentId): array
{
    return ["t.status = 'published' AND (t.visibility = 'all' OR EXISTS (SELECT 1 FROM test_classes tc JOIN class_students cs ON cs.class_id = tc.class_id WHERE tc.test_id = t.id AND cs.user_id = ?))", [$studentId]];
}

function student_can_see_test(int $testId, int $studentId): bool
{
    [$cond, $p] = student_test_scope($studentId);
    return (bool) q_val("SELECT 1 FROM tests t WHERE t.id = ? AND $cond", array_merge([$testId], $p));
}

function test_sections(int $testId): array
{
    return q_all('SELECT * FROM test_sections WHERE test_id = ? ORDER BY position', [$testId]);
}

function full_attempts_used(int $testId, int $userId): int
{
    return (int) q_val("SELECT COUNT(*) FROM attempts WHERE test_id = ? AND user_id = ? AND kind = 'full'", [$testId, $userId]);
}

function section_deadline(array $section, bool $timed): ?string
{
    return $timed && $section['time_limit_minutes'] ? date('Y-m-d H:i:s', time() + (int) $section['time_limit_minutes'] * 60) : null;
}

/** Create a full attempt with one attempt_answers row per question (= the attempt's fixed question list). */
function start_attempt(array $test, int $userId, bool $timed): int
{
    return tx(function () use ($test, $userId, $timed) {
        $sections = test_sections((int) $test['id']);
        $isToefl = $test['mode'] === 'toefl';
        $deadline = null;
        if ($timed) {
            $deadline = $isToefl ? section_deadline($sections[0], true) : date('Y-m-d H:i:s', time() + (int) $test['time_limit_minutes'] * 60);
        }
        q("INSERT INTO attempts (test_id, user_id, kind, is_timed, status, current_section_position, deadline_at, started_at) VALUES (?, ?, 'full', ?, 'in_progress', ?, ?, ?)",
            [$test['id'], $userId, $timed ? 1 : 0, $isToefl ? $sections[0]['position'] : null, $deadline, now()]);
        $aid = (int) db()->lastInsertId();
        $pos = 0;
        foreach ($sections as $s) {
            $qs = q_all('SELECT sq.question_id FROM section_questions sq JOIN questions q ON q.id = sq.question_id WHERE sq.section_id = ? ORDER BY sq.position', [$s['id']]);
            foreach ($qs as $row) {
                q('INSERT INTO attempt_answers (attempt_id, question_id, section_id, position) VALUES (?, ?, ?, ?)', [$aid, $row['question_id'], $s['id'], ++$pos]);
            }
        }
        return $aid;
    });
}

/** Retry attempt: only wrong or unanswered questions of $parent, never timed (PRD 6.9). */
function start_retry(array $parent): int
{
    return tx(function () use ($parent) {
        q("INSERT INTO attempts (test_id, user_id, kind, parent_attempt_id, is_timed, status, started_at) VALUES (?, ?, 'retry', ?, 0, 'in_progress', ?)",
            [$parent['test_id'], $parent['user_id'], $parent['id'], now()]);
        $aid = (int) db()->lastInsertId();
        q('INSERT INTO attempt_answers (attempt_id, question_id, section_id, position)
           SELECT ?, question_id, section_id, position FROM attempt_answers WHERE attempt_id = ? AND (is_correct = 0 OR is_correct IS NULL) ORDER BY position', [$aid, $parent['id']]);
        return $aid;
    });
}

/** Move a TOEFL attempt to its next section, or submit after the last one. Caller holds the row lock. */
function advance_section(array $attempt): void
{
    $next = q_one('SELECT * FROM test_sections WHERE test_id = ? AND position > ? ORDER BY position LIMIT 1', [$attempt['test_id'], (int) $attempt['current_section_position']]);
    if (!$next) {
        grade_attempt((int) $attempt['id']);
        return;
    }
    q('UPDATE attempts SET current_section_position = ?, deadline_at = ? WHERE id = ?', [$next['position'], section_deadline($next, (bool) $attempt['is_timed']), $attempt['id']]);
}

/** Finish the active section by the student (TOEFL "Finish section"). */
function finish_section(int $attemptId, int $position): void
{
    tx(function () use ($attemptId, $position) {
        $a = q_one('SELECT * FROM attempts WHERE id = ? FOR UPDATE', [$attemptId]);
        if ($a && $a['status'] === 'in_progress' && (int) $a['current_section_position'] === $position) {
            advance_section($a);
        }
    });
}

/** Grade and close an attempt. Idempotent: an already submitted attempt is left untouched (PRD 10.2). */
function submit_attempt(int $attemptId): void
{
    tx(function () use ($attemptId) {
        $a = q_one('SELECT * FROM attempts WHERE id = ? FOR UPDATE', [$attemptId]);
        if ($a && $a['status'] === 'in_progress') {
            grade_attempt($attemptId);
        }
    });
}

/** Must run inside a transaction with the attempt row locked. */
function grade_attempt(int $attemptId): void
{
    $a = q_one('SELECT a.*, t.mode FROM attempts a JOIN tests t ON t.id = a.test_id WHERE a.id = ?', [$attemptId]);
    $rows = q_all('SELECT aa.*, q.type, q.options, q.correct_option, q.accepted_answers, q.points, ts.section_type
        FROM attempt_answers aa JOIN questions q ON q.id = aa.question_id JOIN test_sections ts ON ts.id = aa.section_id
        WHERE aa.attempt_id = ? ORDER BY aa.position', [$attemptId]);
    $isToefl = $a['mode'] === 'toefl';
    $correct = $wrong = $unanswered = 0;
    $pc = $pt = 0;
    $sec = [];
    foreach ($rows as $r) {
        $answered = $r['type'] === 'mc' ? $r['selected_option'] !== null : trim((string) $r['answer_text']) !== '';
        if ($r['type'] === 'mc') {
            $ok = $answered && (int) $r['selected_option'] === (int) $r['correct_option'];
            $snap = ['correct_option' => (int) $r['correct_option'], 'options' => json_decode((string) $r['options'], true) ?: []];
        } else {
            $acc = json_decode((string) $r['accepted_answers'], true) ?: [];
            $ok = $answered && grade_fill($r['answer_text'], $acc);
            $snap = ['accepted' => $acc];
        }
        $pts = $isToefl ? 1 : (int) $r['points'];
        q('UPDATE attempt_answers SET is_correct = ?, correct_snapshot = ? WHERE attempt_id = ? AND question_id = ?',
            [$ok ? 1 : 0, json_encode($snap, JSON_UNESCAPED_UNICODE), $attemptId, $r['question_id']]);
        $ok ? $correct++ : ($answered ? $wrong++ : $unanswered++);
        $pt += $pts;
        $pc += $ok ? $pts : 0;
        $sid = (int) $r['section_id'];
        $sec[$sid] ??= ['section_id' => $sid, 'type' => $r['section_type'], 'n' => 0, 'raw' => 0, 'pts' => 0, 'pts_ok' => 0];
        $sec[$sid]['n']++;
        $sec[$sid]['raw'] += $ok ? 1 : 0;
        $sec[$sid]['pts'] += $pts;
        $sec[$sid]['pts_ok'] += $ok ? $pts : 0;
    }
    $scoreNormal = $scoreToefl = null;
    $sectionScores = [];
    if ($a['kind'] === 'full') {
        if ($isToefl) {
            $table = toefl_table();
            $scaled = ['listening' => 31, 'structure' => 31, 'reading' => 31];
            foreach (test_sections((int) $a['test_id']) as $s) {
                $x = $sec[(int) $s['id']] ?? ['n' => 0, 'raw' => 0];
                $type = $s['section_type'];
                $eq = toefl_raw_eq($type, $x['raw'], $x['n']);
                $scaled[$type] = toefl_scaled($type, $eq, $table);
                $sectionScores[] = ['section_id' => (int) $s['id'], 'n' => $x['n'], 'raw' => $x['raw'], 'raw_eq' => $eq, 'scaled' => $scaled[$type]];
            }
            $scoreToefl = toefl_total($scaled['listening'], $scaled['structure'], $scaled['reading']);
        } else {
            $scoreNormal = score_normal($pc, $pt);
            foreach ($sec as $x) {
                $sectionScores[] = ['section_id' => $x['section_id'], 'n' => $x['n'], 'raw' => $x['raw'], 'score' => score_normal($x['pts_ok'], $x['pts'])];
            }
        }
    }
    $submitted = now();
    q("UPDATE attempts SET status = 'submitted', submitted_at = ?, duration_seconds = GREATEST(0, TIMESTAMPDIFF(SECOND, started_at, ?)), deadline_at = NULL,
       score_normal = ?, score_toefl = ?, section_scores = ?, correct_count = ?, wrong_count = ?, unanswered_count = ? WHERE id = ?",
        [$submitted, $submitted, $scoreNormal, $scoreToefl, $sectionScores ? json_encode($sectionScores) : null, $correct, $wrong, $unanswered, $attemptId]);
}

/**
 * Close or advance attempts whose deadline passed more than 10 s ago (PRD 10.2).
 * Scope: a student id, or a list of attempt ids.
 */
function finalize_expired_attempts(?int $userId = null, ?array $attemptIds = null): void
{
    $cutoff = date('Y-m-d H:i:s', time() - DEADLINE_GRACE);
    if ($userId !== null) {
        $ids = q("SELECT id FROM attempts WHERE user_id = ? AND status = 'in_progress' AND deadline_at IS NOT NULL AND deadline_at < ?", [$userId, $cutoff])->fetchAll(PDO::FETCH_COLUMN);
    } elseif ($attemptIds) {
        $ids = q("SELECT id FROM attempts WHERE id IN (" . in_list($attemptIds) . ") AND status = 'in_progress' AND deadline_at IS NOT NULL AND deadline_at < ?", [...$attemptIds, $cutoff])->fetchAll(PDO::FETCH_COLUMN);
    } else {
        return;
    }
    foreach ($ids as $id) {
        tx(function () use ($id, $cutoff) {
            $a = q_one("SELECT a.*, t.mode FROM attempts a JOIN tests t ON t.id = a.test_id WHERE a.id = ? FOR UPDATE", [$id]);
            if (!$a || $a['status'] !== 'in_progress' || !$a['deadline_at'] || $a['deadline_at'] >= $cutoff) {
                return;
            }
            // TOEFL: lock this section and start the next one from now; never cascade (PRD 10.2 note).
            $a['mode'] === 'toefl' ? advance_section($a) : grade_attempt((int) $a['id']);
        });
    }
}

/** Finalize expired attempts of students that a staff page is about to show. */
function finalize_for_students(array $studentIds): void
{
    if (!$studentIds) {
        return;
    }
    $ids = q("SELECT id FROM attempts WHERE user_id IN (" . in_list($studentIds) . ") AND status = 'in_progress' AND deadline_at IS NOT NULL AND deadline_at < ?", [...$studentIds, date('Y-m-d H:i:s', time() - DEADLINE_GRACE)])->fetchAll(PDO::FETCH_COLUMN);
    if ($ids) {
        finalize_expired_attempts(null, array_map('intval', $ids));
    }
}

/** Load an attempt for viewing: owner student, or staff with access to that student. */
function require_attempt_view(int $attemptId): array
{
    $u = require_login();
    $a = q_one('SELECT a.*, t.title, t.mode, t.show_review, t.description, t.created_by AS test_owner FROM attempts a JOIN tests t ON t.id = a.test_id WHERE a.id = ?', [$attemptId]) ?? abort(404);
    if ($u['role'] === 'student') {
        if ((int) $a['user_id'] !== (int) $u['id']) {
            abort(403);
        }
    } else {
        require_student_access((int) $a['user_id']);
    }
    return $a;
}
