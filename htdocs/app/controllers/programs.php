<?php
declare(strict_types=1);

function programs_index(): void
{
    require_role('admin');
    $rows = q_all('SELECT p.*, (SELECT COUNT(*) FROM classes c WHERE c.program_id = p.id) AS class_count,
                   (SELECT COUNT(*) FROM cognitive_params cp WHERE cp.program_id = p.id AND cp.is_active = 1) AS param_count
                   FROM programs p ORDER BY p.is_active DESC, p.name');
    render('programs/index', ['rows' => $rows], t('nav.programs'));
}

function programs_edit(): void
{
    require_role('admin');
    $id = get_int('id');
    $program = $id ? (q_one('SELECT * FROM programs WHERE id = ?', [$id]) ?? abort(404)) : ['id' => 0, 'name' => '', 'code' => '', 'certificate_text' => 'has successfully completed the program', 'is_active' => 1];
    $params = [];
    if ($id) {
        $params = q_all('SELECT cp.*, (SELECT COUNT(*) FROM report_scores rs WHERE rs.param_id = cp.id) AS used FROM cognitive_params cp WHERE cp.program_id = ? ORDER BY cp.position, cp.id', [$id]);
        foreach ($params as &$pm) {
            $pm['tags'] = q('SELECT st.name FROM cognitive_param_skill_tags x JOIN skill_tags st ON st.id = x.skill_tag_id WHERE x.param_id = ? ORDER BY st.name', [$pm['id']])->fetchAll(PDO::FETCH_COLUMN);
        }
        unset($pm);
    }
    $errors = $_SESSION['form_errors'] ?? [];
    if (isset($_SESSION['form_old'])) {
        $program = $_SESSION['form_old'] + $program;
    }
    unset($_SESSION['form_errors'], $_SESSION['form_old']);
    $scripts = ['js/tags.js'];
    render('programs/edit', compact('program', 'params', 'errors', 'scripts'), $id ? $program['name'] : t('programs.new'));
}

function programs_save(): void
{
    require_role('admin');
    $id = in_int('id') ?? 0;
    $name = in_str('name');
    $code = strtoupper(in_str('code'));
    $text = in_str('certificate_text');
    $active = !empty(input()['is_active']) ? 1 : 0;
    $errors = [];
    if ($name === '' || len($name) > 100) {
        $errors['name'] = t('programs.err_name');
    }
    if (!preg_match('/^[A-Z]{2,6}$/', $code)) {
        $errors['code'] = t('programs.err_code');
    } elseif (q_val('SELECT 1 FROM programs WHERE code = ? AND id <> ?', [$code, $id])) {
        $errors['code'] = t('programs.err_code_taken');
    }
    if ($text === '' || len($text) > 300) {
        $errors['certificate_text'] = t('programs.err_text');
    }
    if ($errors) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_old'] = ['name' => $name, 'code' => $code, 'certificate_text' => $text, 'is_active' => $active];
        redirect('programs/edit', $id ? ['id' => $id] : []);
    }
    if ($id) {
        q('SELECT id FROM programs WHERE id = ?', [$id])->fetch() ?: abort(404);
        q('UPDATE programs SET name = ?, code = ?, certificate_text = ?, is_active = ? WHERE id = ?', [$name, $code, $text, $active, $id]);
    } else {
        q('INSERT INTO programs (name, code, certificate_text, is_active) VALUES (?, ?, ?, ?)', [$name, $code, $text, $active]);
        $id = (int) db()->lastInsertId();
    }
    flash('success', t('common.saved_flash'));
    redirect('programs/edit', ['id' => $id]);
}

function programs_delete(): void
{
    require_role('admin');
    $id = in_int('id') ?? 0;
    q_one('SELECT id FROM programs WHERE id = ?', [$id]) ?? abort(404);
    if (q_val('SELECT 1 FROM classes WHERE program_id = ? LIMIT 1', [$id])) {
        flash('error', t('programs.err_delete_used'));
        redirect('programs/edit', ['id' => $id]);
    }
    tx(function () use ($id) {
        q('DELETE x FROM cognitive_param_skill_tags x JOIN cognitive_params cp ON cp.id = x.param_id WHERE cp.program_id = ?', [$id]);
        q('DELETE FROM cognitive_params WHERE program_id = ?', [$id]);
        q('DELETE FROM certificate_sequences WHERE program_id = ?', [$id]);
        q('DELETE FROM programs WHERE id = ?', [$id]);
    });
    flash('success', t('programs.deleted'));
    redirect('programs/index');
}

/** Save the cognitive parameter list of a program (PRD 7.2). */
function programs_params(): void
{
    require_role('admin');
    $programId = in_int('program_id') ?? 0;
    q_one('SELECT id FROM programs WHERE id = ?', [$programId]) ?? abort(404);
    $rows = is_array(input()['params'] ?? null) ? input()['params'] : [];
    $existing = [];
    foreach (q_all('SELECT cp.id, (SELECT COUNT(*) FROM report_scores rs WHERE rs.param_id = cp.id) AS used FROM cognitive_params cp WHERE cp.program_id = ?', [$programId]) as $r) {
        $existing[(int) $r['id']] = (int) $r['used'];
    }
    $errors = [];
    $clean = [];
    $activeCount = 0;
    foreach (array_values($rows) as $i => $r) {
        $pid = (int) ($r['id'] ?? 0);
        $name = trim((string) ($r['name'] ?? ''));
        $delete = !empty($r['delete']);
        if ($pid && !isset($existing[$pid])) {
            abort(400);
        }
        if (!$pid && $name === '') {
            continue; // blank "add" row
        }
        if ($delete) {
            if ($pid && $existing[$pid] > 0) {
                $errors[] = t('params.err_delete_used', ['name' => $name]);
            }
            $clean[] = ['id' => $pid, 'delete' => true];
            continue;
        }
        if ($name === '' || len($name) > 60) {
            $errors[] = t('params.err_name', ['n' => $i + 1]);
        }
        $desc = trim((string) ($r['description'] ?? ''));
        if (len($desc) > 300) {
            $errors[] = t('params.err_desc', ['name' => $name]);
        }
        $active = !empty($r['is_active']) ? 1 : 0;
        $activeCount += $active;
        $tags = array_filter(array_map('trim', explode(',', (string) ($r['tags'] ?? ''))), 'strlen');
        $clean[] = ['id' => $pid, 'delete' => false, 'name' => $name, 'description' => $desc ?: null, 'is_active' => $active, 'tags' => $tags];
    }
    if ($activeCount < 1 || $activeCount > 12) {
        $errors[] = t('params.err_count');
    }
    if ($errors) {
        foreach ($errors as $er) {
            flash('error', $er);
        }
        redirect('programs/edit', ['id' => $programId]);
    }
    require_once APP_DIR . '/lib/tags.php';
    tx(function () use ($clean, $programId) {
        $pos = 0;
        foreach ($clean as $r) {
            if ($r['delete']) {
                if ($r['id']) {
                    q('DELETE FROM cognitive_param_skill_tags WHERE param_id = ?', [$r['id']]);
                    q('DELETE FROM cognitive_params WHERE id = ?', [$r['id']]);
                }
                continue;
            }
            $pos++;
            if ($r['id']) {
                q('UPDATE cognitive_params SET name = ?, description = ?, position = ?, is_active = ? WHERE id = ?', [$r['name'], $r['description'], $pos, $r['is_active'], $r['id']]);
                $pid = $r['id'];
            } else {
                q('INSERT INTO cognitive_params (program_id, name, description, position, is_active) VALUES (?, ?, ?, ?, ?)', [$programId, $r['name'], $r['description'], $pos, $r['is_active']]);
                $pid = (int) db()->lastInsertId();
            }
            q('DELETE FROM cognitive_param_skill_tags WHERE param_id = ?', [$pid]);
            foreach (tag_ids_for_names($r['tags']) as $tid) {
                q('INSERT IGNORE INTO cognitive_param_skill_tags (param_id, skill_tag_id) VALUES (?, ?)', [$pid, $tid]);
            }
        }
    });
    flash('success', t('params.saved'));
    redirect('programs/edit', ['id' => $programId]);
}
