<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/tags.php';

/** Shared filter for the question bank and the test builder picker. Returns [where, params]. */
function _question_filter(array $f): array
{
    $where = ['q.is_archived = 0'];
    $params = [];
    if (($f['q'] ?? '') !== '') {
        $where[] = '(q.prompt LIKE ? OR q.explanation LIKE ?)';
        $params[] = '%' . $f['q'] . '%';
        $params[] = '%' . $f['q'] . '%';
    }
    if (in_array($f['type'] ?? '', ['mc', 'fill'], true)) {
        $where[] = 'q.type = ?';
        $params[] = $f['type'];
    }
    if (!empty($f['tag'])) {
        $where[] = 'EXISTS (SELECT 1 FROM question_skill_tags x WHERE x.question_id = q.id AND x.skill_tag_id = ?)';
        $params[] = (int) $f['tag'];
    }
    if (!empty($f['creator'])) {
        $where[] = 'q.created_by = ?';
        $params[] = (int) $f['creator'];
    }
    $passage = $f['passage'] ?? '';
    if ($passage === 'none') {
        $where[] = 'q.passage_id IS NULL';
    } elseif ($passage === 'any') {
        $where[] = 'q.passage_id IS NOT NULL';
    } elseif (ctype_digit((string) $passage) && $passage !== '') {
        $where[] = 'q.passage_id = ?';
        $params[] = (int) $passage;
    }
    return [implode(' AND ', $where), $params];
}

/** Tags for a list of question ids: [question_id => [names]] */
function question_tags(array $ids): array
{
    if (!$ids) {
        return [];
    }
    $out = [];
    foreach (q_all('SELECT x.question_id, st.name FROM question_skill_tags x JOIN skill_tags st ON st.id = x.skill_tag_id WHERE x.question_id IN (' . in_list($ids) . ') ORDER BY st.name', $ids) as $r) {
        $out[(int) $r['question_id']][] = $r['name'];
    }
    return $out;
}

function _filter_options(): array
{
    return [
        'tagOptions' => q_all('SELECT id, name FROM skill_tags ORDER BY name'),
        'creators' => q_all("SELECT DISTINCT u.id, u.name FROM users u JOIN questions q ON q.created_by = u.id ORDER BY u.name"),
        'passages' => q_all("SELECT id, type, COALESCE(title, CONCAT('#', id)) AS label FROM passages ORDER BY id DESC LIMIT 300"),
    ];
}

function questions_index(): void
{
    require_staff();
    $f = ['q' => trim((string) ($_GET['q'] ?? '')), 'type' => $_GET['type'] ?? '', 'tag' => get_int('tag'), 'creator' => get_int('creator'), 'passage' => (string) ($_GET['passage'] ?? '')];
    [$where, $params] = _question_filter($f);
    $p = paginate((int) q_val("SELECT COUNT(*) FROM questions q WHERE $where", $params));
    $rows = q_all("SELECT q.id, q.type, q.prompt, q.passage_id, q.created_by, u.name AS creator, p.title AS passage_title, p.type AS passage_type,
        (SELECT COUNT(*) FROM attempt_answers aa WHERE aa.question_id = q.id) AS used
        FROM questions q JOIN users u ON u.id = q.created_by LEFT JOIN passages p ON p.id = q.passage_id
        WHERE $where ORDER BY q.id DESC LIMIT {$p['limit']} OFFSET {$p['offset']}", $params);
    $tags = question_tags(array_map(fn($r) => (int) $r['id'], $rows));
    render('questions/index', compact('rows', 'p', 'f', 'tags') + _filter_options(), t('nav.question_bank'));
}

function _can_edit_question(array $q): bool
{
    return is_admin() || (int) $q['created_by'] === uid();
}

function questions_edit(): void
{
    require_staff();
    $id = get_int('id');
    if ($id) {
        $q = q_one('SELECT * FROM questions WHERE id = ?', [$id]) ?? abort(404);
        $q['options'] = json_decode((string) $q['options'], true) ?: [];
        $q['accepted_answers'] = json_decode((string) $q['accepted_answers'], true) ?: [];
        $q['tags'] = question_tags([$id])[$id] ?? [];
        $q['used'] = (int) q_val('SELECT COUNT(DISTINCT attempt_id) FROM attempt_answers WHERE question_id = ? AND is_correct IS NOT NULL', [$id]);
        $q['in_attempts'] = (bool) q_val('SELECT 1 FROM attempt_answers WHERE question_id = ? LIMIT 1', [$id]);
    } else {
        $pid = get_int('passage_id');
        $q = ['id' => 0, 'type' => 'mc', 'prompt' => '', 'options' => ['', '', '', ''], 'correct_option' => null, 'accepted_answers' => [''], 'explanation' => '',
            'points' => 1, 'passage_id' => $pid ?: null, 'tags' => [], 'used' => 0, 'in_attempts' => false, 'created_by' => uid(), 'is_archived' => 0];
    }
    if (isset($_SESSION['form_old'])) {
        $q = $_SESSION['form_old'] + $q;
    }
    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_old'], $_SESSION['form_errors']);
    $canEdit = _can_edit_question($q);
    $passages = q_all("SELECT id, type, COALESCE(title, CONCAT('#', id)) AS label FROM passages ORDER BY id DESC LIMIT 300");
    $scripts = ['js/tags.js', 'js/editor.js'];
    render('questions/edit', compact('q', 'errors', 'canEdit', 'passages', 'scripts'), $id ? t('q.edit_title', ['id' => $id]) : t('q.new'));
}

function questions_save(): void
{
    require_staff();
    $in = input();
    $id = in_int('id') ?? 0;
    $old = null;
    if ($id) {
        $old = q_one('SELECT * FROM questions WHERE id = ?', [$id]) ?? abort(404);
        if (!_can_edit_question($old)) {
            abort(403);
        }
    }
    $type = in_str('type');
    $prompt = in_str('prompt');
    $explanation = in_str('explanation');
    $points = in_int('points') ?? 1;
    $passageId = in_int('passage_id') ?: null;
    $tags = array_values(array_unique(array_filter(array_map('tag_clean', explode(',', in_str('tags'))), 'strlen')));
    $options = array_map(fn($o) => trim(str_replace("\r\n", "\n", (string) $o)), is_array($in['options'] ?? null) ? $in['options'] : []);
    $correct = in_int('correct');
    $accepted = array_values(array_filter(array_map(fn($a) => trim((string) $a), is_array($in['accepted'] ?? null) ? $in['accepted'] : []), 'strlen'));

    $errors = [];
    if (!in_array($type, ['mc', 'fill'], true)) {
        $errors['type'] = t('q.err_type');
    } elseif ($old && $old['type'] !== $type && q_val('SELECT 1 FROM attempt_answers WHERE question_id = ? LIMIT 1', [$id])) {
        $errors['type'] = t('q.err_type_locked');
    }
    if ($prompt === '' || len($prompt) > 5000) {
        $errors['prompt'] = t('q.err_prompt');
    }
    if (len($explanation) < 10 || len($explanation) > 3000) {
        $errors['explanation'] = t('q.err_explanation');
    }
    if ($points < 1 || $points > 5) {
        $errors['points'] = t('q.err_points');
    }
    if (count($tags) < 1 || count($tags) > 3) {
        $errors['tags'] = t('q.err_tags');
    } else {
        foreach ($tags as $tg) {
            if (len($tg) > 60) {
                $errors['tags'] = t('q.err_tag_long');
            }
        }
    }
    if ($passageId && !q_val('SELECT 1 FROM passages WHERE id = ?', [$passageId])) {
        $errors['passage_id'] = t('q.err_passage');
    }
    if ($type === 'mc') {
        // Drop blank option rows, keeping the correct answer pointing at the same text.
        $kept = [];
        $newCorrect = null;
        foreach (array_values($options) as $i => $o) {
            if ($o !== '') {
                if ($i === $correct) {
                    $newCorrect = count($kept);
                }
                $kept[] = $o;
            }
        }
        $options = $kept;
        $correct = $newCorrect;
        if (count($options) < 2 || count($options) > 5) {
            $errors['options'] = t('q.err_options');
        } elseif (array_filter($options, fn($o) => len($o) > 500)) {
            $errors['options'] = t('q.err_option_long');
        }
        if ($correct === null || $correct < 0 || $correct >= count($options)) {
            $errors['correct'] = t('q.err_correct');
        }
    } elseif ($type === 'fill') {
        if (preg_match_all('/_{3,}/', $prompt) !== 1) {
            $errors['prompt'] = t('q.err_blank');
        }
        if (count($accepted) < 1 || count($accepted) > 10) {
            $errors['accepted'] = t('q.err_accepted');
        } elseif (array_filter($accepted, fn($a) => len($a) > 200)) {
            $errors['accepted'] = t('q.err_accepted_long');
        }
    }
    if ($errors) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_old'] = ['type' => $type, 'prompt' => $prompt, 'explanation' => $explanation, 'points' => $points, 'passage_id' => $passageId,
            'tags' => $tags, 'options' => $options ?: ['', ''], 'correct_option' => $correct, 'accepted_answers' => $accepted ?: ['']];
        redirect('questions/edit', array_filter(['id' => $id]));
    }
    $optJson = $type === 'mc' ? json_encode(array_values($options), JSON_UNESCAPED_UNICODE) : null;
    $accJson = $type === 'fill' ? json_encode($accepted, JSON_UNESCAPED_UNICODE) : null;
    $correctOpt = $type === 'mc' ? $correct : null;
    $id = tx(function () use ($id, $type, $prompt, $optJson, $correctOpt, $accJson, $explanation, $points, $passageId, $tags) {
        if ($id) {
            q('UPDATE questions SET type = ?, prompt = ?, options = ?, correct_option = ?, accepted_answers = ?, explanation = ?, points = ?, passage_id = ? WHERE id = ?',
                [$type, $prompt, $optJson, $correctOpt, $accJson, $explanation, $points, $passageId, $id]);
        } else {
            q('INSERT INTO questions (type, prompt, options, correct_option, accepted_answers, explanation, points, passage_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$type, $prompt, $optJson, $correctOpt, $accJson, $explanation, $points, $passageId, uid()]);
            $id = (int) db()->lastInsertId();
        }
        q('DELETE FROM question_skill_tags WHERE question_id = ?', [$id]);
        foreach (tag_ids_for_names($tags, true) as $tid) {
            q('INSERT INTO question_skill_tags (question_id, skill_tag_id) VALUES (?, ?)', [$id, $tid]);
        }
        return $id;
    });
    flash('success', t('q.saved'));
    if (!empty($in['save_new'])) {
        redirect('questions/edit', array_filter(['passage_id' => $passageId]));
    }
    redirect('questions/edit', ['id' => $id]);
}

/** Delete when never used in an attempt; otherwise archive (PRD 10.4). */
function questions_remove(): void
{
    require_staff();
    $id = in_int('id') ?? 0;
    $q = q_one('SELECT * FROM questions WHERE id = ?', [$id]) ?? abort(404);
    if (!_can_edit_question($q)) {
        abort(403);
    }
    if (q_val('SELECT 1 FROM attempt_answers WHERE question_id = ? LIMIT 1', [$id])) {
        q('UPDATE questions SET is_archived = 1 WHERE id = ?', [$id]);
        flash('success', t('q.archived'));
    } else {
        tx(function () use ($id) {
            q('DELETE FROM section_questions WHERE question_id = ?', [$id]);
            q('DELETE FROM question_skill_tags WHERE question_id = ?', [$id]);
            q('DELETE FROM questions WHERE id = ?', [$id]);
        });
        flash('success', t('q.deleted'));
    }
    redirect('questions/index');
}

function questions_preview(): void
{
    require_staff();
    $text = mb_substr(in_str('text'), 0, 10000);
    json_out(['html' => !empty(input()['lines']) ? render_passage_lines($text) : render_text($text)]);
}

function questions_tags(): void
{
    require_staff();
    $q = tag_clean((string) ($_GET['q'] ?? ''));
    $rows = $q === '' ? [] : q('SELECT name FROM skill_tags WHERE name LIKE ? ORDER BY name LIMIT 10', ['%' . $q . '%'])->fetchAll(PDO::FETCH_COLUMN);
    json_out(['tags' => $rows]);
}
