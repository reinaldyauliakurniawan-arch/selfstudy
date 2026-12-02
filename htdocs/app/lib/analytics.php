<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/exam.php';

const SKILL_MIN_QUESTIONS = 10;
const SKILL_WINDOW_DAYS = 90;

/**
 * Skill accuracy from full, submitted attempts (PRD 6.10). Unanswered counts as wrong (is_correct = 0).
 * @return array [ ['name','correct','total','pct','enough'] ] weakest first, "not enough data" last
 */
function skill_stats(array $studentIds, ?string $from = null, ?string $to = null): array
{
    if (!$studentIds) {
        return [];
    }
    $from ??= date('Y-m-d H:i:s', time() - SKILL_WINDOW_DAYS * 86400);
    $params = [...$studentIds, $from];
    $toSql = '';
    if ($to) {
        $toSql = ' AND a.submitted_at <= ?';
        $params[] = $to;
    }
    $rows = q_all("SELECT st.id, st.name, COUNT(*) AS total, SUM(aa.is_correct = 1) AS correct
        FROM attempts a JOIN attempt_answers aa ON aa.attempt_id = a.id
        JOIN question_skill_tags x ON x.question_id = aa.question_id JOIN skill_tags st ON st.id = x.skill_tag_id
        WHERE a.user_id IN (" . in_list($studentIds) . ") AND a.kind = 'full' AND a.status = 'submitted' AND a.submitted_at >= ?$toSql
        GROUP BY st.id, st.name", $params);
    foreach ($rows as &$r) {
        $r['total'] = (int) $r['total'];
        $r['correct'] = (int) $r['correct'];
        $r['pct'] = (int) round($r['correct'] / max(1, $r['total']) * 100);
        $r['enough'] = $r['total'] >= SKILL_MIN_QUESTIONS;
    }
    unset($r);
    usort($rows, fn($a, $b) => [$b['enough'], $a['pct'], $a['name']] <=> [$a['enough'], $b['pct'], $b['name']]);
    return $rows;
}

function student_progress_data(int $studentId): array
{
    $attempts = q_all("SELECT a.id, a.submitted_at, a.score_normal, a.score_toefl, t.title, t.mode
        FROM attempts a JOIN tests t ON t.id = a.test_id
        WHERE a.user_id = ? AND a.kind = 'full' AND a.status = 'submitted' ORDER BY a.submitted_at", [$studentId]);
    $normal = array_values(array_filter($attempts, fn($a) => $a['mode'] === 'normal'));
    $toefl = array_values(array_filter($attempts, fn($a) => $a['mode'] === 'toefl'));
    $last5 = array_slice($normal, -5);
    $summary = [
        'done' => count($attempts),
        'last_normal' => $normal ? (int) end($normal)['score_normal'] : null,
        'avg5' => $last5 ? (int) round(array_sum(array_column($last5, 'score_normal')) / count($last5)) : null,
        'last_toefl' => $toefl ? (int) end($toefl)['score_toefl'] : null,
    ];
    $point = fn($a, $key) => ['date' => fmt_date($a['submitted_at']), 'title' => $a['title'], 'score' => (int) $a[$key], 'id' => (int) $a['id']];
    $trend = [
        'normal' => array_map(fn($a) => $point($a, 'score_normal'), $normal),
        'toefl' => array_map(fn($a) => $point($a, 'score_toefl'), $toefl),
    ];
    $skills = skill_stats([$studentId]);
    return compact('summary', 'trend', 'skills') + ['next' => practice_next($studentId, $skills)];
}

/** Up to 3 published tests that train the weakest skill with enough data (PRD 6.10.4). */
function practice_next(int $studentId, array $skills): array
{
    $weak = null;
    foreach ($skills as $s) {
        if ($s['enough']) {
            $weak = $s;
            break;
        }
    }
    if (!$weak) {
        return ['skill' => null, 'tests' => []];
    }
    [$cond, $params] = student_test_scope($studentId);
    $tests = q_all("SELECT t.id, t.title, t.mode, COUNT(*) AS n,
        EXISTS (SELECT 1 FROM attempts a WHERE a.test_id = t.id AND a.user_id = ? AND a.kind = 'full') AS tried
        FROM tests t JOIN test_sections ts ON ts.test_id = t.id JOIN section_questions sq ON sq.section_id = ts.id
        JOIN question_skill_tags x ON x.question_id = sq.question_id AND x.skill_tag_id = ?
        WHERE $cond GROUP BY t.id, t.title, t.mode ORDER BY tried, n DESC, t.id DESC LIMIT 3", [$studentId, $weak['id'], ...$params]);
    return ['skill' => $weak, 'tests' => $tests];
}

/** Class tab "Progress" for tutors (PRD 6.10). */
function class_progress_data(array $class): array
{
    $students = q_all('SELECT u.id, u.name FROM class_students cs JOIN users u ON u.id = cs.user_id WHERE cs.class_id = ? ORDER BY u.name', [$class['id']]);
    $ids = array_map(fn($s) => (int) $s['id'], $students);
    finalize_for_students($ids);
    $rows = [];
    foreach ($students as $s) {
        $agg = q_one("SELECT COUNT(*) AS done, ROUND(AVG(CASE WHEN t.mode = 'normal' THEN a.score_normal END)) AS avg_normal, MAX(a.submitted_at) AS last
            FROM attempts a JOIN tests t ON t.id = a.test_id WHERE a.user_id = ? AND a.kind = 'full' AND a.status = 'submitted'", [$s['id']]);
        $lastToefl = q_val("SELECT a.score_toefl FROM attempts a JOIN tests t ON t.id = a.test_id WHERE a.user_id = ? AND a.kind = 'full' AND a.status = 'submitted' AND t.mode = 'toefl' ORDER BY a.submitted_at DESC LIMIT 1", [$s['id']]);
        $lastActivity = q_val('SELECT MAX(COALESCE(aa.answered_at, a.started_at)) FROM attempts a LEFT JOIN attempt_answers aa ON aa.attempt_id = a.id WHERE a.user_id = ?', [$s['id']]);
        $weak = null;
        foreach (skill_stats([(int) $s['id']]) as $sk) {
            if ($sk['enough']) {
                $weak = $sk;
                break;
            }
        }
        $rows[] = [
            'id' => (int) $s['id'], 'name' => $s['name'], 'done' => (int) $agg['done'],
            'avg_normal' => $agg['avg_normal'] === null ? null : (int) $agg['avg_normal'],
            'last_toefl' => $lastToefl === null ? null : (int) $lastToefl,
            'weak' => $weak ? $weak['name'] . ' (' . $weak['pct'] . '%)' : null,
            'last' => $lastActivity,
        ];
    }
    return ['progressRows' => $rows, 'classSkills' => skill_stats($ids)];
}
