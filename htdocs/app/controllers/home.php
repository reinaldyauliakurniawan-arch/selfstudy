<?php
declare(strict_types=1);

function home_index(): void
{
    $u = require_login();
    if ($u['role'] === 'student') {
        require_once APP_DIR . '/lib/analytics.php';
        finalize_expired_attempts((int) $u['id']);
        $active = q_all("SELECT a.id, a.kind, a.started_at, t.title FROM attempts a JOIN tests t ON t.id = a.test_id WHERE a.user_id = ? AND a.status = 'in_progress' ORDER BY a.started_at DESC", [$u['id']]);
        $recent = q_all("SELECT a.id, a.submitted_at, a.score_normal, a.score_toefl, t.title, t.mode FROM attempts a JOIN tests t ON t.id = a.test_id
            WHERE a.user_id = ? AND a.kind = 'full' AND a.status = 'submitted' ORDER BY a.submitted_at DESC LIMIT 3", [$u['id']]);
        $reports = q_all("SELECT r.id, r.released_at, c.name AS class_name, p.name AS program_name FROM reports r JOIN classes c ON c.id = r.class_id JOIN programs p ON p.id = c.program_id
            WHERE r.student_id = ? AND r.status = 'released' AND r.released_at >= ? ORDER BY r.released_at DESC", [$u['id'], date('Y-m-d H:i:s', time() - 30 * 86400)]);
        $next = practice_next((int) $u['id'], skill_stats([(int) $u['id']]));
        render('home/student', compact('u', 'active', 'recent', 'reports', 'next'), t('nav.home'));
        return;
    }
    $ids = my_class_ids();
    $where = $ids === null ? '1=1' : ($ids ? 'c.id IN (' . in_list($ids) . ')' : '0=1');
    $classes = q_all("SELECT c.id, c.name, c.period_start, c.period_end, c.program_id, p.name AS program_name,
        (SELECT COUNT(*) FROM class_students cs WHERE cs.class_id = c.id) AS students
        FROM classes c JOIN programs p ON p.id = c.program_id WHERE $where ORDER BY c.period_end DESC, c.name", $ids ?? []);
    foreach ($classes as &$c) {
        $c['incomplete'] = _incomplete_reports($c);
    }
    unset($c);
    render('home/staff', compact('u', 'classes'), t('nav.home'));
}

/** Students whose report is not yet complete (missing score, attendance, or comment). */
function _incomplete_reports(array $c): int
{
    $params = q('SELECT id FROM cognitive_params WHERE program_id = ? AND is_active = 1', [$c['program_id']])->fetchAll(PDO::FETCH_COLUMN);
    $n = count($params);
    $complete = (int) q_val('SELECT COUNT(*) FROM reports r JOIN class_students cs ON cs.class_id = r.class_id AND cs.user_id = r.student_id
        WHERE r.class_id = ? AND r.attended_sessions IS NOT NULL AND CHAR_LENGTH(r.affective_comment) >= 20
        AND (SELECT COUNT(*) FROM report_scores rs JOIN cognitive_params cp ON cp.id = rs.param_id AND cp.is_active = 1 WHERE rs.report_id = r.id) >= ?', [$c['id'], $n]);
    return max(0, (int) $c['students'] - $complete);
}
