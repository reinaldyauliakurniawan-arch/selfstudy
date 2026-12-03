<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/exam.php';

/** Test the current staff user may edit: creator or admin. */
function _test_for_edit(int $id): array
{
    require_staff();
    $t = q_one('SELECT * FROM tests WHERE id = ?', [$id]) ?? abort(404);
    if (!is_admin() && (int) $t['created_by'] !== uid()) {
        abort(403);
    }
    return $t;
}

/** Test the current staff user may view results for: admin, creator, or tutor of a class it is visible to. */
function _test_for_view(int $id): array
{
    require_staff();
    $t = q_one('SELECT * FROM tests WHERE id = ?', [$id]) ?? abort(404);
    if (is_admin() || (int) $t['created_by'] === uid()) {
        return $t;
    }
    $ok = q_val('SELECT 1 FROM test_classes tc JOIN class_tutors ct ON ct.class_id = tc.class_id WHERE tc.test_id = ? AND ct.user_id = ? LIMIT 1', [$id, uid()]);
    if (!$ok) {
        abort(403);
    }
    return $t;
}

function _has_attempts(int $testId): bool
{
    return (bool) q_val('SELECT 1 FROM attempts WHERE test_id = ? LIMIT 1', [$testId]);
}

function tests_index(): void
{
    require_staff();
    $params = [];
    $where = '1=1';
    $canView = '1';
    if (!is_admin()) {
        // Same rule as _test_for_view(); tests open to all students are listed too, for preview only.
        $canView = '(t.created_by = ' . (int) uid() . ' OR EXISTS (SELECT 1 FROM test_classes tc JOIN class_tutors ct ON ct.class_id = tc.class_id WHERE tc.test_id = t.id AND ct.user_id = ' . (int) uid() . '))';
        $where = "($canView OR t.visibility = 'all')";
    }
    $status = in_array($_GET['status'] ?? '', ['draft', 'published'], true) ? $_GET['status'] : '';
    if ($status) {
        $where .= ' AND t.status = ?';
        $params[] = $status;
    }
    $p = paginate((int) q_val("SELECT COUNT(*) FROM tests t WHERE $where", $params));
    $rows = q_all("SELECT t.*, u.name AS creator, $canView AS can_view,
        (SELECT COUNT(*) FROM section_questions sq JOIN test_sections ts ON ts.id = sq.section_id WHERE ts.test_id = t.id) AS qcount,
        (SELECT COUNT(*) FROM attempts a WHERE a.test_id = t.id AND a.kind = 'full' AND a.status = 'submitted') AS done
        FROM tests t JOIN users u ON u.id = t.created_by WHERE $where ORDER BY REGEXP_REPLACE(t.title, '[0-9]+', ''), CAST(REGEXP_SUBSTR(t.title, '[0-9]+') AS UNSIGNED), t.title LIMIT {$p['limit']} OFFSET {$p['offset']}", $params);
    render('tests/index', compact('rows', 'p', 'status'), t('nav.tests'));
}

/** Classes the current user may target: admin all, tutor own. */
function _target_classes(): array
{
    $ids = my_class_ids();
    if ($ids === null) {
        return q_all('SELECT id, name FROM classes ORDER BY period_end DESC, name');
    }
    return $ids ? q_all('SELECT id, name FROM classes WHERE id IN (' . in_list($ids) . ') ORDER BY period_end DESC, name', $ids) : [];
}

function tests_edit(): void
{
    require_staff();
    $id = get_int('id');
    if ($id) {
        $test = _test_for_edit($id);
    } else {
        $test = ['id' => 0, 'title' => '', 'description' => '', 'mode' => ($_GET['mode'] ?? '') === 'toefl' ? 'toefl' : 'normal', 'timer_policy' => '', 'time_limit_minutes' => null,
            'show_review' => 1, 'max_attempts' => null, 'visibility' => is_admin() ? 'all' : 'classes', 'status' => 'draft'];
        $test['timer_policy'] = $test['mode'] === 'toefl' ? 'always_on' : 'student_choice';
        if ($test['mode'] === 'normal') $test['time_limit_minutes'] = 30; // student_choice requires a limit
    }
    if (isset($_SESSION['form_old'])) {
        $test = $_SESSION['form_old'] + $test;
    }
    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_old'], $_SESSION['form_errors']);
    $classes = _target_classes();
    $selected = $id ? array_map('intval', q('SELECT class_id FROM test_classes WHERE test_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN)) : [];
    $sections = [];
    if ($id) {
        foreach (test_sections($id) as $s) {
            $s['questions'] = q_all('SELECT q.id, q.type, q.prompt, q.passage_id, q.is_archived, p.title AS passage_title, p.type AS passage_type
                FROM section_questions sq JOIN questions q ON q.id = sq.question_id LEFT JOIN passages p ON p.id = q.passage_id
                WHERE sq.section_id = ? ORDER BY sq.position', [$s['id']]);
            $sections[] = $s;
        }
    }
    $hasAttempts = $id && _has_attempts($id);
    $problems = $id ? _publish_problems($test, $sections, $selected) : [];
    render('tests/edit', compact('test', 'errors', 'classes', 'selected', 'sections', 'hasAttempts', 'problems'), $id ? $test['title'] : t('tests.new'));
}

function tests_save(): void
{
    require_staff();
    $id = in_int('id') ?? 0;
    $old = $id ? _test_for_edit($id) : null;
    $title = in_str('title');
    $desc = in_str('description');
    $mode = in_str('mode');
    $timer = in_str('timer_policy');
    $limit = in_int('time_limit_minutes');
    $review = !empty(input()['show_review']) ? 1 : 0;
    $maxRaw = in_str('max_attempts');
    $max = $maxRaw === '' ? null : in_int('max_attempts');
    $visibility = is_admin() && in_str('visibility') === 'all' ? 'all' : 'classes';
    $classIds = array_values(array_unique(array_map('intval', is_array(input()['classes'] ?? null) ? input()['classes'] : [])));
    $allowed = array_map(fn($c) => (int) $c['id'], _target_classes());

    $errors = [];
    if ($title === '' || len($title) > 120) {
        $errors['title'] = t('tests.err_title');
    }
    if (len($desc) > 500) {
        $errors['description'] = t('tests.err_desc');
    }
    if (!in_array($mode, ['normal', 'toefl'], true)) {
        $errors['mode'] = t('tests.err_mode');
    } elseif ($old && $old['mode'] !== $mode && _has_attempts($id)) {
        $errors['mode'] = t('tests.err_mode_locked');
    } elseif ($old && $old['mode'] === 'normal' && $mode === 'toefl' && count(test_sections($id)) > 3) {
        $errors['mode'] = t('tests.err_mode_sections');
    }
    if (!in_array($timer, ['off', 'student_choice', 'always_on'], true)) {
        $errors['timer_policy'] = t('tests.err_timer');
    }
    if ($mode === 'normal' && $timer !== 'off' && ($limit === null || $limit < 1 || $limit > 300)) {
        $errors['time_limit_minutes'] = t('tests.err_limit');
    }
    if ($maxRaw !== '' && ($max === null || $max < 1 || $max > 20)) {
        $errors['max_attempts'] = t('tests.err_max');
    }
    if (array_diff($classIds, $allowed)) {
        abort(403);
    }
    if ($errors) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_old'] = ['title' => $title, 'description' => $desc, 'mode' => $mode, 'timer_policy' => $timer, 'time_limit_minutes' => $limit, 'show_review' => $review, 'max_attempts' => $max, 'visibility' => $visibility];
        redirect('tests/edit', array_filter(['id' => $id, 'mode' => $id ? null : $mode]));
    }
    $limitVal = $mode === 'normal' && $timer !== 'off' ? $limit : null;
    $id = tx(function () use ($id, $old, $title, $desc, $mode, $timer, $limitVal, $review, $max, $visibility, $classIds, $allowed) {
        if ($id) {
            q('UPDATE tests SET title = ?, description = ?, mode = ?, timer_policy = ?, time_limit_minutes = ?, show_review = ?, max_attempts = ?, visibility = ? WHERE id = ?',
                [$title, $desc ?: null, $mode, $timer, $limitVal, $review, $max, $visibility, $id]);
        } else {
            q('INSERT INTO tests (title, description, mode, timer_policy, time_limit_minutes, show_review, max_attempts, visibility, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$title, $desc ?: null, $mode, $timer, $limitVal, $review, $max, $visibility, 'draft', uid()]);
            $id = (int) db()->lastInsertId();
            if ($mode === 'normal') {
                q("INSERT INTO test_sections (test_id, position, section_type, title) VALUES (?, 1, 'general', ?)", [$id, t('tests.section_default')]);
            }
        }
        // Keep classes this user can't see (another tutor's class); replace the ones they can.
        if ($allowed) {
            q('DELETE FROM test_classes WHERE test_id = ? AND class_id IN (' . in_list($allowed) . ')', [$id, ...$allowed]);
        }
        foreach ($classIds as $cid) {
            q('INSERT IGNORE INTO test_classes (test_id, class_id) VALUES (?, ?)', [$id, $cid]);
        }
        if ($mode === 'toefl') {
            _ensure_toefl_sections($id);
        }
        return $id;
    });
    flash('success', t('common.saved_flash'));
    redirect('tests/edit', ['id' => $id]);
}

/** TOEFL tests have exactly 3 fixed sections (PRD 6.6). Reuses existing sections in order. */
function _ensure_toefl_sections(int $testId): void
{
    $existing = test_sections($testId);
    $i = 0;
    foreach (['listening', 'structure', 'reading'] as $type) {
        $s = $existing[$i] ?? null;
        if ($s) {
            q('UPDATE test_sections SET position = ?, section_type = ?, title = ?, time_limit_minutes = COALESCE(time_limit_minutes, ?) WHERE id = ?',
                [$i + 1, $type, TOEFL_TITLES[$type], TOEFL_DEFAULT_MIN[$type], $s['id']]);
        } else {
            q('INSERT INTO test_sections (test_id, position, section_type, title, time_limit_minutes) VALUES (?, ?, ?, ?, ?)',
                [$testId, $i + 1, $type, TOEFL_TITLES[$type], TOEFL_DEFAULT_MIN[$type]]);
        }
        $i++;
    }
}

function _publish_problems(array $test, array $sections, array $classIds): array
{
    $p = [];
    if (!$sections) {
        $p[] = t('tests.p_no_sections');
    }
    foreach ($sections as $s) {
        if (!$s['questions']) {
            $p[] = t('tests.p_empty_section', ['title' => $s['title']]);
        }
        if (array_filter($s['questions'], fn($q) => $q['is_archived'])) {
            $p[] = t('tests.p_archived', ['title' => $s['title']]);
        }
        if ($test['mode'] === 'toefl' && $test['timer_policy'] !== 'off' && !$s['time_limit_minutes']) {
            $p[] = t('tests.p_section_time', ['title' => $s['title']]);
        }
    }
    if ($test['mode'] === 'normal' && $test['timer_policy'] !== 'off' && !$test['time_limit_minutes']) {
        $p[] = t('tests.p_time');
    }
    if ($test['mode'] === 'toefl' && array_column($sections, 'section_type') !== ['listening', 'structure', 'reading']) {
        $p[] = t('tests.p_toefl_sections');
    }
    if ($test['visibility'] === 'classes' && !$classIds) {
        $p[] = t(is_admin() ? 'tests.p_no_class_admin' : 'tests.p_no_class');
    }
    $noAudio = (int) q_val("SELECT COUNT(DISTINCT p.id) FROM test_sections ts JOIN section_questions sq ON sq.section_id = ts.id JOIN questions q ON q.id = sq.question_id
        JOIN passages p ON p.id = q.passage_id WHERE ts.test_id = ? AND p.type = 'listening' AND (p.drive_file_id IS NULL OR p.drive_file_id = '')", [$test['id']]);
    if ($noAudio) {
        $p[] = t('tests.p_no_audio', ['n' => $noAudio]);
    }
    return $p;
}

/** Staff preview of the student test screen: every section on one page, no attempt row, nothing saved. */
function tests_preview(): void
{
    require_staff();
    $test = q_one('SELECT * FROM tests WHERE id = ?', [get_int('id')]) ?? abort(404);
    // Questions only, no student data: tutors may preview any test open to all students, like the ones their classes get.
    if (!is_admin() && (int) $test['created_by'] !== uid() && $test['visibility'] !== 'all') {
        _test_for_view((int) $test['id']);
    }
    $sections = test_sections((int) $test['id']);
    $questions = q_all('SELECT sq.question_id, sq.section_id, NULL AS selected_option, NULL AS answer_text, 0 AS is_flagged,
        q.type, q.prompt, q.options, q.passage_id
        FROM test_sections ts JOIN section_questions sq ON sq.section_id = ts.id JOIN questions q ON q.id = sq.question_id
        WHERE ts.test_id = ? ORDER BY ts.position, sq.position', [$test['id']]);
    $passageIds = array_values(array_unique(array_filter(array_map(fn($q) => (int) $q['passage_id'], $questions))));
    $passages = $passageIds ? array_column(q_all('SELECT id, type, title, body_text, drive_file_id FROM passages WHERE id IN (' . in_list($passageIds) . ')', $passageIds), null, 'id') : [];
    render('exam/take', [
        'a' => ['id' => 0, 'title' => $test['title'], 'kind' => 'full'], 'isToefl' => false, 'current' => null, 'questions' => $questions, 'passages' => $passages,
        'remaining' => null, 'sectionTitles' => array_column($sections, 'title', 'id'), 'sectionCount' => count($sections), 'previewOf' => (int) $test['id'],
        'bodyClass' => 'exam-body', 'bare' => true, 'mainClass' => '', 'scripts' => ['js/exam.js'],
    ], t('tests.preview_title', ['title' => $test['title']]));
}

function tests_status(): void
{
    $test = _test_for_edit(in_int('id') ?? 0);
    $to = in_str('status') === 'published' ? 'published' : 'draft';
    if ($to === 'published') {
        $sections = [];
        foreach (test_sections((int) $test['id']) as $s) {
            $s['questions'] = q_all('SELECT q.id, q.is_archived FROM section_questions sq JOIN questions q ON q.id = sq.question_id WHERE sq.section_id = ?', [$s['id']]);
            $sections[] = $s;
        }
        $classIds = q('SELECT class_id FROM test_classes WHERE test_id = ?', [$test['id']])->fetchAll(PDO::FETCH_COLUMN);
        if ($problems = _publish_problems($test, $sections, $classIds)) {
            foreach ($problems as $pr) {
                flash('error', $pr);
            }
            redirect('tests/edit', ['id' => $test['id']]);
        }
    }
    q('UPDATE tests SET status = ? WHERE id = ?', [$to, $test['id']]);
    flash('success', t($to === 'draft' ? 'tests.unpublished' : ($test['visibility'] === 'all' ? 'tests.published_all' : 'tests.published')));
    redirect('tests/edit', ['id' => $test['id']]);
}

function tests_delete(): void
{
    $test = _test_for_edit(in_int('id') ?? 0);
    if (_has_attempts((int) $test['id'])) {
        flash('error', t('tests.err_delete_used'));
        redirect('tests/edit', ['id' => $test['id']]);
    }
    tx(function () use ($test) {
        q('DELETE sq FROM section_questions sq JOIN test_sections ts ON ts.id = sq.section_id WHERE ts.test_id = ?', [$test['id']]);
        q('DELETE FROM test_sections WHERE test_id = ?', [$test['id']]);
        q('DELETE FROM test_classes WHERE test_id = ?', [$test['id']]);
        q('DELETE FROM tests WHERE id = ?', [$test['id']]);
    });
    flash('success', t('tests.deleted'));
    redirect('tests/index');
}

/** Section add / update / remove (normal mode) and time limit (TOEFL). */
function tests_section(): void
{
    $test = _test_for_edit(in_int('test_id') ?? 0);
    $tid = (int) $test['id'];
    $op = in_str('op');
    $sid = in_int('section_id') ?? 0;
    $section = $sid ? (q_one('SELECT * FROM test_sections WHERE id = ? AND test_id = ?', [$sid, $tid]) ?? abort(404)) : null;
    if ($op === 'add' && $test['mode'] === 'normal') {
        $n = count(test_sections($tid));
        if ($n >= 10) {
            flash('error', t('tests.err_max_sections'));
        } else {
            q("INSERT INTO test_sections (test_id, position, section_type, title) VALUES (?, ?, 'general', ?)", [$tid, $n + 1, t('tests.section_n', ['n' => $n + 1])]);
        }
    } elseif ($op === 'update' && $section) {
        $title = in_str('title');
        $type = in_str('section_type');
        $limit = in_int('time_limit_minutes');
        if ($test['mode'] === 'toefl') {
            if ($limit === null || $limit < 1 || $limit > 120) {
                flash('error', t('tests.err_section_limit'));
            } else {
                q('UPDATE test_sections SET time_limit_minutes = ? WHERE id = ?', [$limit, $sid]);
                flash('success', t('common.saved_flash'));
            }
        } elseif ($title === '' || len($title) > 120 || !in_array($type, ['general', 'listening', 'structure', 'reading'], true)) {
            flash('error', t('tests.err_section'));
        } else {
            q('UPDATE test_sections SET title = ?, section_type = ? WHERE id = ?', [$title, $type, $sid]);
            flash('success', t('common.saved_flash'));
        }
    } elseif ($op === 'remove' && $section && $test['mode'] === 'normal') {
        if (count(test_sections($tid)) <= 1) {
            flash('error', t('tests.err_min_sections'));
        } else {
            tx(function () use ($sid, $tid) {
                q('DELETE FROM section_questions WHERE section_id = ?', [$sid]);
                q('DELETE FROM test_sections WHERE id = ?', [$sid]);
                $pos = 0;
                foreach (test_sections($tid) as $s) {
                    q('UPDATE test_sections SET position = ? WHERE id = ?', [++$pos, $s['id']]);
                }
            });
        }
    } elseif ($op === 'move' && $section && $test['mode'] === 'normal') {
        $dir = in_int('dir') === -1 ? -1 : 1;
        $other = q_one('SELECT * FROM test_sections WHERE test_id = ? AND position = ?', [$tid, (int) $section['position'] + $dir]);
        if ($other) {
            tx(function () use ($section, $other) {
                q('UPDATE test_sections SET position = ? WHERE id = ?', [$other['position'], $section['id']]);
                q('UPDATE test_sections SET position = ? WHERE id = ?', [$section['position'], $other['id']]);
            });
        }
    }
    q('UPDATE tests SET updated_at = NOW() WHERE id = ?', [$tid]);
    redirect('tests/edit', ['id' => $tid, '_' => 's' . $sid]);
}

/** Question picker for one section. */
function tests_pick(): void
{
    require_once APP_DIR . '/controllers/questions.php';
    $section = q_one('SELECT * FROM test_sections WHERE id = ?', [get_int('section')]) ?? abort(404);
    $test = _test_for_edit((int) $section['test_id']);
    $f = ['q' => trim((string) ($_GET['q'] ?? '')), 'type' => $_GET['type'] ?? '', 'tag' => get_int('tag'), 'creator' => get_int('creator'), 'passage' => (string) ($_GET['passage'] ?? '')];
    [$where, $params] = _question_filter($f);
    $p = paginate((int) q_val("SELECT COUNT(*) FROM questions q WHERE $where", $params));
    $rows = q_all("SELECT q.id, q.type, q.prompt, q.passage_id, p.title AS passage_title, p.type AS passage_type,
        (SELECT COUNT(*) FROM questions q2 WHERE q2.passage_id = q.passage_id AND q2.is_archived = 0) AS passage_count,
        EXISTS (SELECT 1 FROM section_questions sq WHERE sq.section_id = ? AND sq.question_id = q.id) AS in_section
        FROM questions q LEFT JOIN passages p ON p.id = q.passage_id WHERE $where ORDER BY q.id DESC LIMIT {$p['limit']} OFFSET {$p['offset']}", [$section['id'], ...$params]);
    $tags = question_tags(array_map(fn($r) => (int) $r['id'], $rows));
    render('tests/pick', compact('section', 'test', 'rows', 'p', 'f', 'tags') + _filter_options(), t('tests.pick_title'));
}

/** Add questions to a section. Questions with a passage bring all questions of that passage, grouped (PRD 6.5). */
function tests_add_questions(): void
{
    $section = q_one('SELECT * FROM test_sections WHERE id = ?', [in_int('section_id') ?? 0]) ?? abort(404);
    $test = _test_for_edit((int) $section['test_id']);
    $ids = array_values(array_unique(array_map('intval', is_array(input()['questions'] ?? null) ? input()['questions'] : [])));
    if (!$ids) {
        flash('error', t('tests.err_pick_none'));
        redirect('tests/pick', ['section' => $section['id']]);
    }
    $added = tx(function () use ($section, $ids) {
        $sid = (int) $section['id'];
        // Whole test, not just this section: an attempt holds each question once (PK attempt_id, question_id).
        $have = array_flip(array_map('intval', q('SELECT sq.question_id FROM section_questions sq JOIN test_sections ts ON ts.id = sq.section_id WHERE ts.test_id = ?', [(int) $section['test_id']])->fetchAll(PDO::FETCH_COLUMN)));
        $pos = (int) q_val('SELECT COALESCE(MAX(position), 0) FROM section_questions WHERE section_id = ?', [$sid]);
        $added = 0;
        $donePassages = [];
        foreach (q_all('SELECT id, passage_id FROM questions WHERE is_archived = 0 AND id IN (' . in_list($ids) . ') ORDER BY id', $ids) as $q) {
            $group = [(int) $q['id']];
            if ($q['passage_id']) {
                if (isset($donePassages[$q['passage_id']])) {
                    continue;
                }
                $donePassages[$q['passage_id']] = true;
                $group = array_map('intval', q('SELECT id FROM questions WHERE passage_id = ? AND is_archived = 0 ORDER BY id', [$q['passage_id']])->fetchAll(PDO::FETCH_COLUMN));
            }
            foreach ($group as $qid) {
                if (!isset($have[$qid])) {
                    q('INSERT INTO section_questions (section_id, question_id, position) VALUES (?, ?, ?)', [$sid, $qid, ++$pos]);
                    $have[$qid] = true;
                    $added++;
                }
            }
        }
        _regroup_section($sid);
        return $added;
    });
    q('UPDATE tests SET updated_at = NOW() WHERE id = ?', [$test['id']]);
    flash('success', t('tests.added_n', ['n' => $added]));
    redirect('tests/edit', ['id' => $test['id']]);
}

/** Renumber positions and pull questions of the same passage next to each other (first occurrence wins). */
function _regroup_section(int $sid): void
{
    $rows = q_all('SELECT sq.question_id, q.passage_id FROM section_questions sq JOIN questions q ON q.id = sq.question_id WHERE sq.section_id = ? ORDER BY sq.position, q.id', [$sid]);
    $blocks = [];
    foreach ($rows as $r) {
        $key = $r['passage_id'] ? 'p' . $r['passage_id'] : 'q' . $r['question_id'];
        $blocks[$key][] = (int) $r['question_id'];
    }
    $pos = 0;
    foreach ($blocks as $qs) {
        foreach ($qs as $qid) {
            q('UPDATE section_questions SET position = ? WHERE section_id = ? AND question_id = ?', [++$pos, $sid, $qid]);
        }
    }
}

/** Move a block (single question or whole passage group) up/down, or remove one question. */
function tests_question(): void
{
    $section = q_one('SELECT * FROM test_sections WHERE id = ?', [in_int('section_id') ?? 0]) ?? abort(404);
    $test = _test_for_edit((int) $section['test_id']);
    $sid = (int) $section['id'];
    $qid = in_int('question_id') ?? 0;
    $op = in_str('op');
    tx(function () use ($sid, $qid, $op) {
        if ($op === 'remove') {
            q('DELETE FROM section_questions WHERE section_id = ? AND question_id = ?', [$sid, $qid]);
            _regroup_section($sid);
            return;
        }
        $rows = q_all('SELECT sq.question_id, q.passage_id FROM section_questions sq JOIN questions q ON q.id = sq.question_id WHERE sq.section_id = ? ORDER BY sq.position', [$sid]);
        $blocks = [];
        $mine = null;
        foreach ($rows as $r) {
            $key = $r['passage_id'] ? 'p' . $r['passage_id'] : 'q' . $r['question_id'];
            if (!isset($blocks[$key])) {
                $blocks[$key] = [];
            }
            $blocks[$key][] = (int) $r['question_id'];
            if ((int) $r['question_id'] === $qid) {
                $mine = $key;
            }
        }
        $keys = array_keys($blocks);
        $i = array_search($mine, $keys, true);
        $j = $i === false ? false : $i + ($op === 'up' ? -1 : 1);
        if ($i === false || $j < 0 || $j >= count($keys)) {
            return;
        }
        [$keys[$i], $keys[$j]] = [$keys[$j], $keys[$i]];
        $pos = 0;
        foreach ($keys as $k) {
            foreach ($blocks[$k] as $q) {
                q('UPDATE section_questions SET position = ? WHERE section_id = ? AND question_id = ?', [++$pos, $sid, $q]);
            }
        }
    });
    q('UPDATE tests SET updated_at = NOW() WHERE id = ?', [$test['id']]);
    redirect('tests/edit', ['id' => $test['id'], '_' => 'q' . $qid]);
}

/** Results for one test: one row per student in scope (PRD 9). */
function tests_results(): void
{
    $test = _test_for_view(get_int('id'));
    $params = [$test['id']];
    $scope = '';
    if (!is_admin()) {
        $scope = ' AND a.user_id IN (SELECT cs.user_id FROM class_students cs JOIN class_tutors ct ON ct.class_id = cs.class_id WHERE ct.user_id = ?)';
        $params[] = uid();
    }
    $studentIds = array_map('intval', q("SELECT DISTINCT a.user_id FROM attempts a WHERE a.test_id = ?$scope", $params)->fetchAll(PDO::FETCH_COLUMN));
    finalize_for_students($studentIds);
    $attempts = q_all("SELECT a.id, a.user_id, a.status, a.kind, a.score_normal, a.score_toefl, a.submitted_at, a.started_at, u.name
        FROM attempts a JOIN users u ON u.id = a.user_id WHERE a.test_id = ? AND a.kind = 'full'$scope ORDER BY u.name, a.started_at", $params);
    $students = [];
    foreach ($attempts as $a) {
        $s = &$students[$a['user_id']];
        $s['name'] = $a['name'];
        $s['id'] = (int) $a['user_id'];
        $s['attempts'][] = $a;
        $score = $test['mode'] === 'toefl' ? $a['score_toefl'] : $a['score_normal'];
        $s['best'] ??= null;
        if ($a['status'] === 'submitted' && $score !== null && ($s['best'] === null || $score > $s['best'])) {
            $s['best'] = (int) $score;
        }
        $s['last'] = max($s['last'] ?? '', (string) ($a['submitted_at'] ?? $a['started_at']));
        unset($s);
    }
    render('tests/results', ['test' => $test, 'students' => array_values($students)], t('tests.results_title', ['title' => $test['title']]));
}
