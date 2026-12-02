<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/exam.php';

function _student(): array
{
    $u = require_role('student');
    finalize_expired_attempts((int) $u['id']);
    return $u;
}

/** Student test list with best score and attempts left (PRD 9). */
function exam_index(): void
{
    $u = _student();
    [$cond, $params] = student_test_scope((int) $u['id']);
    $filter = in_array($_GET['f'] ?? '', ['todo', 'done'], true) ? $_GET['f'] : '';
    $rows = q_all("SELECT t.id, t.title, t.mode, t.timer_policy, t.time_limit_minutes, t.max_attempts,
        (SELECT COUNT(*) FROM section_questions sq JOIN test_sections ts ON ts.id = sq.section_id WHERE ts.test_id = t.id) AS qcount,
        (SELECT SUM(time_limit_minutes) FROM test_sections ts WHERE ts.test_id = t.id) AS toefl_minutes,
        (SELECT COUNT(*) FROM attempts a WHERE a.test_id = t.id AND a.user_id = ? AND a.kind = 'full') AS used,
        (SELECT COUNT(*) FROM attempts a WHERE a.test_id = t.id AND a.user_id = ? AND a.kind = 'full' AND a.status = 'submitted') AS done,
        (SELECT MAX(IF(t.mode = 'toefl', a.score_toefl, a.score_normal)) FROM attempts a WHERE a.test_id = t.id AND a.user_id = ? AND a.kind = 'full' AND a.status = 'submitted') AS best,
        (SELECT a.id FROM attempts a WHERE a.test_id = t.id AND a.user_id = ? AND a.status = 'in_progress' AND a.kind = 'full' LIMIT 1) AS active_id
        FROM tests t WHERE $cond ORDER BY t.updated_at DESC", [$u['id'], $u['id'], $u['id'], $u['id'], ...$params]);
    if ($filter === 'todo') {
        $rows = array_values(array_filter($rows, fn($r) => !$r['done']));
    } elseif ($filter === 'done') {
        $rows = array_values(array_filter($rows, fn($r) => $r['done']));
    }
    render('exam/index', compact('rows', 'filter'), t('nav.tests'));
}

function exam_start(): void
{
    $u = _student();
    $testId = get_int('test');
    if (!student_can_see_test($testId, (int) $u['id'])) {
        abort(404);
    }
    $test = q_one('SELECT * FROM tests WHERE id = ?', [$testId]);
    $sections = q_all('SELECT ts.*, (SELECT COUNT(*) FROM section_questions sq WHERE sq.section_id = ts.id) AS qcount FROM test_sections ts WHERE ts.test_id = ? ORDER BY ts.position', [$testId]);
    $used = full_attempts_used($testId, (int) $u['id']);
    $active = q_val("SELECT id FROM attempts WHERE test_id = ? AND user_id = ? AND status = 'in_progress' AND kind = 'full' LIMIT 1", [$testId, $u['id']]);
    render('exam/start', compact('test', 'sections', 'used', 'active'), $test['title']);
}

function exam_begin(): void
{
    $u = _student();
    $testId = in_int('test_id') ?? 0;
    if (!student_can_see_test($testId, (int) $u['id'])) {
        abort(404);
    }
    $test = q_one('SELECT * FROM tests WHERE id = ?', [$testId]);
    $active = q_val("SELECT id FROM attempts WHERE test_id = ? AND user_id = ? AND status = 'in_progress' AND kind = 'full' LIMIT 1", [$testId, $u['id']]);
    if ($active) {
        redirect('exam/take', ['id' => $active]);
    }
    if ($test['max_attempts'] && full_attempts_used($testId, (int) $u['id']) >= (int) $test['max_attempts']) {
        flash('error', t('exam.no_attempts_left'));
        redirect('exam/start', ['test' => $testId]);
    }
    if (!q_val('SELECT 1 FROM section_questions sq JOIN test_sections ts ON ts.id = sq.section_id WHERE ts.test_id = ? LIMIT 1', [$testId])) {
        abort(409, t('exam.no_questions'));
    }
    $timed = match ($test['timer_policy']) {
        'always_on' => true,
        'off' => false,
        default => in_str('timed') === '1',
    };
    redirect('exam/take', ['id' => start_attempt($test, (int) $u['id'], $timed)]);
}

/** Own in-progress attempt, locked for nothing (read). */
function _own_attempt(int $id): array
{
    $a = q_one('SELECT a.*, t.title, t.mode, t.show_review FROM attempts a JOIN tests t ON t.id = a.test_id WHERE a.id = ?', [$id]) ?? abort(404);
    if ((int) $a['user_id'] !== uid()) {
        abort(403);
    }
    return $a;
}

function exam_take(): void
{
    _student();
    $a = _own_attempt(get_int('id'));
    if ($a['status'] === 'submitted') {
        flash('info', t('exam.already_submitted'));
        redirect('exam/result', ['id' => $a['id']]);
    }
    $isToefl = $a['mode'] === 'toefl' && $a['kind'] === 'full';
    $sections = test_sections((int) $a['test_id']);
    $current = null;
    if ($isToefl) {
        foreach ($sections as $s) {
            if ((int) $s['position'] === (int) $a['current_section_position']) {
                $current = $s;
            }
        }
    }
    $where = $isToefl ? ' AND aa.section_id = ?' : '';
    $params = $isToefl ? [$a['id'], $current['id']] : [$a['id']];
    $questions = q_all("SELECT aa.question_id, aa.section_id, aa.position, aa.selected_option, aa.answer_text, aa.is_flagged,
        q.type, q.prompt, q.options, q.passage_id
        FROM attempt_answers aa JOIN questions q ON q.id = aa.question_id WHERE aa.attempt_id = ?$where ORDER BY aa.position", $params);
    $passageIds = array_values(array_unique(array_filter(array_map(fn($q) => (int) $q['passage_id'], $questions))));
    $passages = [];
    if ($passageIds) {
        foreach (q_all('SELECT id, type, title, body_text, drive_file_id FROM passages WHERE id IN (' . in_list($passageIds) . ')', $passageIds) as $p) {
            $passages[(int) $p['id']] = $p;
        }
    }
    $remaining = $a['deadline_at'] ? max(0, strtotime($a['deadline_at']) - time()) : null;
    $sectionTitles = array_column($sections, 'title', 'id');
    render('exam/take', [
        'a' => $a, 'isToefl' => $isToefl, 'current' => $current, 'questions' => $questions, 'passages' => $passages,
        'remaining' => $remaining, 'sectionTitles' => $sectionTitles, 'sectionCount' => count($sections),
        'bodyClass' => 'exam-body', 'bare' => true, 'mainClass' => '', 'scripts' => ['js/exam.js'],
    ], $a['title']);
}

/** Save one answer (AJAX). */
function exam_answer(): void
{
    _student();
    $in = input();
    $a = _own_attempt(in_int('attempt_id') ?? 0);
    if ($a['status'] !== 'in_progress') {
        json_err(t('exam.already_submitted'), 409, ['closed' => true]);
    }
    if ($a['deadline_at'] && time() > strtotime($a['deadline_at']) + DEADLINE_GRACE) {
        json_err(t('exam.time_over'), 409, ['closed' => true]);
    }
    $qid = in_int('question_id') ?? 0;
    $row = q_one('SELECT aa.section_id, q.type, q.options, ts.position FROM attempt_answers aa JOIN questions q ON q.id = aa.question_id JOIN test_sections ts ON ts.id = aa.section_id
        WHERE aa.attempt_id = ? AND aa.question_id = ?', [$a['id'], $qid]) ?? abort(404);
    if ($a['mode'] === 'toefl' && $a['kind'] === 'full' && (int) $row['position'] !== (int) $a['current_section_position']) {
        json_err(t('exam.section_locked'), 409, ['closed' => true]);
    }
    $sets = [];
    $vals = [];
    if (array_key_exists('selected_option', $in) && $row['type'] === 'mc') {
        $opt = $in['selected_option'];
        $count = count(json_decode((string) $row['options'], true) ?: []);
        if ($opt !== null && (!is_int($opt) || $opt < 0 || $opt >= $count)) {
            json_err(t('error.400'), 400);
        }
        $sets[] = 'selected_option = ?';
        $vals[] = $opt;
    }
    if (array_key_exists('answer_text', $in) && $row['type'] === 'fill') {
        $text = trim((string) $in['answer_text']);
        if (len($text) > 200) {
            json_err(t('exam.err_answer_long'), 422);
        }
        $sets[] = 'answer_text = ?';
        $vals[] = $text === '' ? null : $text;
    }
    if (array_key_exists('is_flagged', $in)) {
        $sets[] = 'is_flagged = ?';
        $vals[] = !empty($in['is_flagged']) ? 1 : 0;
    }
    if ($sets) {
        $sets[] = 'answered_at = ?';
        $vals[] = now();
        q('UPDATE attempt_answers SET ' . implode(', ', $sets) . ' WHERE attempt_id = ? AND question_id = ?', [...$vals, $a['id'], $qid]);
    }
    json_out(['saved' => true]);
}

function exam_finish_section(): void
{
    _student();
    $a = _own_attempt(in_int('attempt_id') ?? 0);
    if ($a['mode'] !== 'toefl' || $a['kind'] !== 'full') {
        abort(400);
    }
    finish_section((int) $a['id'], in_int('position') ?? 0);
    $after = q_one('SELECT status FROM attempts WHERE id = ?', [$a['id']]);
    json_out(['next' => url($after['status'] === 'submitted' ? 'exam/result' : 'exam/take', ['id' => $a['id']])]);
}

function exam_submit(): void
{
    _student();
    $a = _own_attempt(in_int('attempt_id') ?? 0);
    submit_attempt((int) $a['id']);
    json_out(['next' => url('exam/result', ['id' => $a['id']])]);
}

/** Retry wrong answers: new untimed attempt from a submitted attempt (PRD 6.9). */
function exam_retry(): void
{
    _student();
    $a = _own_attempt(in_int('attempt_id') ?? 0);
    if ($a['status'] !== 'submitted' || !$a['show_review'] || (int) $a['wrong_count'] + (int) $a['unanswered_count'] === 0) {
        abort(400);
    }
    $open = q_val("SELECT id FROM attempts WHERE parent_attempt_id = ? AND status = 'in_progress' LIMIT 1", [$a['id']]);
    redirect('exam/take', ['id' => $open ?: start_retry($a)]);
}

function exam_result(): void
{
    $a = require_attempt_view(get_int('id'));
    if (role() === 'student') {
        finalize_expired_attempts(uid());
        $a = require_attempt_view((int) $a['id']);
    } else {
        finalize_expired_attempts(null, [(int) $a['id']]);
        $a = require_attempt_view((int) $a['id']);
    }
    if ($a['status'] !== 'submitted') {
        if (role() === 'student') {
            redirect('exam/take', ['id' => $a['id']]);
        }
        abort(409, t('exam.not_finished'));
    }
    $student = q_one('SELECT id, name FROM users WHERE id = ?', [$a['user_id']]);
    $sections = array_column(test_sections((int) $a['test_id']), null, 'id');
    $sectionScores = json_decode((string) $a['section_scores'], true) ?: [];
    $items = q_all('SELECT aa.*, q.type, q.prompt, q.explanation, q.passage_id FROM attempt_answers aa JOIN questions q ON q.id = aa.question_id WHERE aa.attempt_id = ? ORDER BY aa.position', [$a['id']]);
    $skills = q_all('SELECT st.name, COUNT(*) AS total, SUM(aa.is_correct = 1) AS correct
        FROM attempt_answers aa JOIN question_skill_tags x ON x.question_id = aa.question_id JOIN skill_tags st ON st.id = x.skill_tag_id
        WHERE aa.attempt_id = ? GROUP BY st.id, st.name ORDER BY SUM(aa.is_correct = 1) / COUNT(*), st.name', [$a['id']]);
    $passageIds = array_values(array_unique(array_filter(array_map(fn($i) => (int) $i['passage_id'], $items))));
    $passages = $passageIds ? array_column(q_all('SELECT * FROM passages WHERE id IN (' . in_list($passageIds) . ')', $passageIds), null, 'id') : [];
    $parent = $a['parent_attempt_id'] ? q_one('SELECT id FROM attempts WHERE id = ?', [$a['parent_attempt_id']]) : null;
    $showReview = $a['show_review'] || role() !== 'student';
    $canRetry = role() === 'student' && $a['show_review'] && ((int) $a['wrong_count'] + (int) $a['unanswered_count']) > 0;
    render('exam/result', compact('a', 'student', 'sections', 'sectionScores', 'items', 'skills', 'passages', 'parent', 'showReview', 'canRetry'), t('result.title', ['title' => $a['title']]));
}
