<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/analytics.php';
require_once APP_DIR . '/lib/certificate.php';

const COMMENT_MIN = 20;
const COMMENT_MAX = 1500;

function class_params(int $programId): array
{
    return q_all('SELECT id, name, description FROM cognitive_params WHERE program_id = ? AND is_active = 1 ORDER BY position, id', [$programId]);
}

function band_for(int $score): array
{
    return q_one('SELECT label, meaning FROM score_bands WHERE ? BETWEEN min_score AND max_score ORDER BY min_score DESC LIMIT 1', [$score]) ?? ['label' => '—', 'meaning' => ''];
}

function class_period_bounds(array $class): array
{
    return [$class['period_start'] . ' 00:00:00', $class['period_end'] . ' 23:59:59'];
}

/** LMS reference per param: accuracy on linked tags during the class period, if ≥ 10 answers (PRD 7.5). */
function lms_reference(int $studentId, array $params, array $class): array
{
    if (!$params) {
        return [];
    }
    [$from, $to] = class_period_bounds($class);
    $rows = q_all("SELECT x.param_id, COUNT(*) AS total, SUM(aa.is_correct = 1) AS correct
        FROM cognitive_param_skill_tags x JOIN question_skill_tags qt ON qt.skill_tag_id = x.skill_tag_id
        JOIN attempt_answers aa ON aa.question_id = qt.question_id JOIN attempts a ON a.id = aa.attempt_id
        WHERE x.param_id IN (" . in_list(array_column($params, 'id')) . ") AND a.user_id = ? AND a.kind = 'full' AND a.status = 'submitted'
          AND a.submitted_at BETWEEN ? AND ?
        GROUP BY x.param_id", [...array_column($params, 'id'), $studentId, $from, $to]);
    $out = [];
    foreach ($rows as $r) {
        if ((int) $r['total'] >= SKILL_MIN_QUESTIONS) {
            $out[(int) $r['param_id']] = (int) round($r['correct'] / $r['total'] * 100);
        }
    }
    return $out;
}

/** Practice summary for the comment panel (PRD 7.5). */
function student_period_summary(int $studentId, array $class): array
{
    [$from, $to] = class_period_bounds($class);
    $att = q_all("SELECT a.score_normal, a.submitted_at, t.mode FROM attempts a JOIN tests t ON t.id = a.test_id
        WHERE a.user_id = ? AND a.kind = 'full' AND a.status = 'submitted' AND a.submitted_at BETWEEN ? AND ? ORDER BY a.submitted_at", [$studentId, $from, $to]);
    $normal = array_values(array_filter($att, fn($a) => $a['mode'] === 'normal'));
    $avg = $normal ? (int) round(array_sum(array_column($normal, 'score_normal')) / count($normal)) : null;
    $trend = null;
    if (count($normal) >= 2) {
        $mid = (strtotime($from) + strtotime($to)) / 2;
        $first = array_filter($normal, fn($a) => strtotime($a['submitted_at']) < $mid);
        $second = array_filter($normal, fn($a) => strtotime($a['submitted_at']) >= $mid);
        if ($first && $second) {
            $d = array_sum(array_column($second, 'score_normal')) / count($second) - array_sum(array_column($first, 'score_normal')) / count($first);
            $trend = $d >= 3 ? 'up' : ($d <= -3 ? 'down' : 'flat');
        }
    }
    $skills = array_values(array_filter(skill_stats([$studentId], $from, $to), fn($s) => $s['enough']));
    return [
        'tests' => count($att),
        'avg' => $avg,
        'trend' => $trend,
        'strong' => $skills ? end($skills)['name'] . ' (' . end($skills)['pct'] . '%)' : null,
        'weak' => $skills ? $skills[0]['name'] . ' (' . $skills[0]['pct'] . '%)' : null,
    ];
}

function report_is_complete(array $row, array $params): bool
{
    foreach ($params as $p) {
        if (($row['scores'][$p['id']] ?? null) === null) {
            return false;
        }
    }
    return $row['attended'] !== null && len((string) $row['comment']) >= COMMENT_MIN;
}

/** One row of the fill table, as JSON for the sheet. */
function report_row(array $class, int $studentId, array $params): array
{
    $s = q_one('SELECT id, name FROM users WHERE id = ?', [$studentId]);
    $r = q_one('SELECT r.*, u.name AS updated_by_name, c.name AS comment_by_name FROM reports r
        LEFT JOIN users u ON u.id = r.updated_by LEFT JOIN users c ON c.id = r.comment_by
        WHERE r.class_id = ? AND r.student_id = ?', [$class['id'], $studentId]);
    $scores = [];
    if ($r) {
        foreach (q_all('SELECT param_id, score FROM report_scores WHERE report_id = ?', [$r['id']]) as $sc) {
            $scores[(int) $sc['param_id']] = (int) $sc['score'];
        }
    }
    $row = [
        'student_id' => (int) $s['id'],
        'name' => $s['name'],
        'scores' => $scores,
        'attended' => $r && $r['attended_sessions'] !== null ? (int) $r['attended_sessions'] : null,
        'comment' => $r['affective_comment'] ?? '',
        'comment_by' => $r['comment_by_name'] ?? null,
        'certificate' => (bool) ($r['issue_certificate'] ?? false),
        'certificate_number' => $r['certificate_number'] ?? null,
        'status' => $r['status'] ?? 'draft',
        'released_at' => $r['released_at'] ?? null,
        'edited_at' => $r['edited_after_release_at'] ?? null,
        'updated_by' => $r['updated_by_name'] ?? null,
        'updated_at' => $r ? fmt_datetime($r['updated_at']) : null,
        'ref' => lms_reference($studentId, $params, $class),
    ];
    $vals = array_values(array_intersect_key($scores, array_flip(array_column($params, 'id'))));
    $row['avg'] = $vals ? (int) round(array_sum($vals) / count($vals)) : null;
    $row['complete'] = report_is_complete($row, $params);
    $row['status_label'] = $row['status'] === 'released'
        ? ($row['edited_at'] ? t('report.status_edited', ['date' => fmt_date($row['edited_at'])]) : t('report.status_released'))
        : ($row['complete'] ? t('report.status_ready') : t('report.status_incomplete'));
    return $row;
}

function report_sheet_data(array $class): array
{
    $params = class_params((int) $class['program_id']);
    $students = q('SELECT u.id FROM class_students cs JOIN users u ON u.id = cs.user_id WHERE cs.class_id = ? ORDER BY u.name', [$class['id']])->fetchAll(PDO::FETCH_COLUMN);
    finalize_for_students(array_map('intval', $students));
    $rows = array_map(fn($sid) => report_row($class, (int) $sid, $params), $students);
    return ['params' => $params, 'reportRows' => $rows];
}

/** Get or create the draft report row; returns its id. */
function report_id_for(int $classId, int $studentId): int
{
    q('INSERT IGNORE INTO reports (class_id, student_id, status, updated_by) VALUES (?, ?, ?, ?)', [$classId, $studentId, 'draft', uid()]);
    return (int) q_val('SELECT id FROM reports WHERE class_id = ? AND student_id = ?', [$classId, $studentId]);
}

/** Everything a report page / print needs. */
function report_document(int $reportId): ?array
{
    $r = q_one('SELECT r.*, s.name AS student_name, c.name AS class_name, c.period_start, c.period_end, c.total_sessions, c.program_id,
        p.name AS program_name, p.code AS program_code, p.certificate_text, cb.name AS comment_by_name
        FROM reports r JOIN users s ON s.id = r.student_id JOIN classes c ON c.id = r.class_id JOIN programs p ON p.id = c.program_id
        LEFT JOIN users cb ON cb.id = r.comment_by WHERE r.id = ?', [$reportId]);
    if (!$r) {
        return null;
    }
    $r['scores'] = q_all('SELECT rs.score, rs.param_name, rs.band_label, rs.band_meaning FROM report_scores rs
        LEFT JOIN cognitive_params cp ON cp.id = rs.param_id WHERE rs.report_id = ? ORDER BY cp.position, rs.param_id', [$reportId]);
    $r['tutors'] = q('SELECT u.name FROM class_tutors ct JOIN users u ON u.id = ct.user_id WHERE ct.class_id = ? ORDER BY u.name', [$r['class_id']])->fetchAll(PDO::FETCH_COLUMN);
    $vals = array_map(fn($s) => (int) $s['score'], $r['scores']);
    $r['overall'] = $vals ? (int) round(array_sum($vals) / count($vals)) : null;
    $r['overall_band'] = $r['overall'] !== null ? band_for($r['overall']) : null;
    return $r;
}

function report_cert_data(array $r): array
{
    return [
        'student_name' => $r['student_name'],
        'certificate_text' => $r['certificate_text'],
        'program_name' => $r['program_name'],
        'period' => fmt_period($r['period_start'], $r['period_end']),
        'tutors' => $r['tutors'],
        'issue_date' => fmt_date_long($r['released_at']),
        'number' => $r['certificate_number'],
    ];
}
