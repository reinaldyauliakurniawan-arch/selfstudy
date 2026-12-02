<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/analytics.php';

function progress_me(): void
{
    $u = require_role('student');
    finalize_expired_attempts((int) $u['id']);
    $data = student_progress_data((int) $u['id']);
    render('progress/student', $data + ['student' => $u, 'staff' => false, 'scripts' => ['vendor/chart.umd.min.js', 'js/analytics.js']], t('nav.my_progress'));
}

/** Read-only progress of one student for tutors/admins, plus their attempt list. */
function progress_student(): void
{
    $student = require_student_access(get_int('id'));
    finalize_for_students([(int) $student['id']]);
    $data = student_progress_data((int) $student['id']);
    $attempts = q_all("SELECT a.id, a.kind, a.status, a.started_at, a.submitted_at, a.score_normal, a.score_toefl, a.correct_count, t.title, t.mode,
        (SELECT COUNT(*) FROM attempt_answers aa WHERE aa.attempt_id = a.id) AS n
        FROM attempts a JOIN tests t ON t.id = a.test_id WHERE a.user_id = ? ORDER BY a.started_at DESC", [$student['id']]);
    $classId = get_int('class');
    $backClass = $classId ? q_one('SELECT id, name FROM classes WHERE id = ?', [$classId]) : null;
    render('progress/student', $data + ['student' => $student, 'staff' => true, 'attempts' => $attempts, 'backClass' => $backClass,
        'scripts' => ['vendor/chart.umd.min.js', 'js/analytics.js']], t('progress.of', ['name' => $student['name']]));
}
