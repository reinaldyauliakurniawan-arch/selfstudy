<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/drive.php';

function _can_edit_passage(array $p): bool
{
    return is_admin() || (int) $p['created_by'] === uid();
}

function passages_edit(): void
{
    require_staff();
    $id = get_int('id');
    $p = $id
        ? (q_one('SELECT * FROM passages WHERE id = ?', [$id]) ?? abort(404))
        : ['id' => 0, 'type' => ($_GET['type'] ?? '') === 'listening' ? 'listening' : 'reading', 'title' => '', 'body_text' => '', 'drive_file_id' => '', 'transcript' => '', 'created_by' => uid(), 'drive_url' => ''];
    $p['drive_url'] = $p['drive_file_id'] ? 'https://drive.google.com/file/d/' . $p['drive_file_id'] . '/view' : '';
    if (isset($_SESSION['form_old'])) {
        $p = $_SESSION['form_old'] + $p;
    }
    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_old'], $_SESSION['form_errors']);
    $questions = $id ? q_all('SELECT id, type, prompt, is_archived FROM questions WHERE passage_id = ? ORDER BY id', [$id]) : [];
    $canEdit = _can_edit_passage($p);
    $scripts = ['js/editor.js'];
    render('passages/edit', compact('p', 'errors', 'questions', 'canEdit', 'scripts'), $id ? t('passage.edit_title') : t('passage.new'));
}

function passages_save(): void
{
    require_staff();
    $id = in_int('id') ?? 0;
    if ($id) {
        $old = q_one('SELECT * FROM passages WHERE id = ?', [$id]) ?? abort(404);
        if (!_can_edit_passage($old)) {
            abort(403);
        }
    }
    $type = in_str('type');
    $title = in_str('title');
    $body = in_str('body_text');
    $url = in_str('drive_url');
    $transcript = in_str('transcript');
    $errors = [];
    $driveId = null;
    if (!in_array($type, ['reading', 'listening'], true)) {
        $errors['type'] = t('q.err_type');
    }
    if (len($title) > 200) {
        $errors['title'] = t('passage.err_title');
    }
    if ($type === 'reading' && ($body === '' || len($body) > 10000)) {
        $errors['body_text'] = t('passage.err_body');
    }
    if ($type === 'listening') {
        $driveId = drive_file_id($url);
        if (!$driveId) {
            $errors['drive_url'] = t('passage.err_drive');
        }
        if (len($transcript) > 10000) {
            $errors['transcript'] = t('passage.err_transcript');
        }
    }
    if ($errors) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_old'] = ['type' => $type, 'title' => $title, 'body_text' => $body, 'drive_url' => $url, 'transcript' => $transcript];
        redirect('passages/edit', array_filter(['id' => $id]));
    }
    $vals = $type === 'reading'
        ? [$type, $title ?: null, $body, null, null]
        : [$type, $title ?: null, null, $driveId, $transcript ?: null];
    if ($id) {
        q('UPDATE passages SET type = ?, title = ?, body_text = ?, drive_file_id = ?, transcript = ? WHERE id = ?', [...$vals, $id]);
    } else {
        q('INSERT INTO passages (type, title, body_text, drive_file_id, transcript, created_by) VALUES (?, ?, ?, ?, ?, ?)', [...$vals, uid()]);
        $id = (int) db()->lastInsertId();
    }
    flash('success', t('passage.saved'));
    redirect('passages/edit', ['id' => $id]);
}

function passages_delete(): void
{
    require_staff();
    $id = in_int('id') ?? 0;
    $p = q_one('SELECT * FROM passages WHERE id = ?', [$id]) ?? abort(404);
    if (!_can_edit_passage($p)) {
        abort(403);
    }
    $n = (int) q_val('SELECT COUNT(*) FROM questions WHERE passage_id = ?', [$id]);
    if ($n > 0) {
        flash('error', t('passage.err_in_use', ['n' => $n]));
        redirect('passages/edit', ['id' => $id]);
    }
    q('DELETE FROM passages WHERE id = ?', [$id]);
    flash('success', t('passage.deleted'));
    redirect('questions/index');
}
