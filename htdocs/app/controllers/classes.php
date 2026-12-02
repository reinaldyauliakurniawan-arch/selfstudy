<?php
declare(strict_types=1);

function classes_index(): void
{
    $u = require_staff();
    $ids = my_class_ids();
    $where = $ids === null ? '1=1' : ($ids ? 'c.id IN (' . in_list($ids) . ')' : '0=1');
    $classes = q_all("SELECT c.*, p.name AS program_name, p.code AS program_code,
        (SELECT COUNT(*) FROM class_students cs WHERE cs.class_id = c.id) AS student_count,
        (SELECT GROUP_CONCAT(u.name ORDER BY u.name SEPARATOR ', ') FROM class_tutors ct JOIN users u ON u.id = ct.user_id WHERE ct.class_id = c.id) AS tutor_names
        FROM classes c JOIN programs p ON p.id = c.program_id WHERE $where ORDER BY c.period_end DESC, c.name", $ids ?? []);
    if ($u['role'] !== 'admin') {
        render('classes/list', ['classes' => $classes], t('nav.classes'));
        return;
    }
    $sheetClasses = q_all("SELECT c.name, p.code AS program, c.period_start AS start, c.period_end AS end, c.total_sessions AS sessions,
        (SELECT GROUP_CONCAT(u.username ORDER BY u.username SEPARATOR ', ') FROM class_tutors ct JOIN users u ON u.id = ct.user_id WHERE ct.class_id = c.id) AS tutors
        FROM classes c JOIN programs p ON p.id = c.program_id ORDER BY c.period_start DESC, c.name");
    $sheetStudents = q_all('SELECT u.name, u.username, c.name AS class FROM class_students cs JOIN users u ON u.id = cs.user_id JOIN classes c ON c.id = cs.class_id ORDER BY c.period_start DESC, c.name, u.name');
    $scripts = ['js/sheet.js', 'js/enroll.js'];
    $tab = ($_GET['tab'] ?? '') === 'sheets' ? 'sheets' : 'list';
    render('classes/admin', compact('classes', 'sheetClasses', 'sheetStudents', 'scripts', 'tab'), t('nav.classes_admin'));
}

/** Accepts YYYY-MM-DD or DD/MM/YYYY. Returns Y-m-d or null. */
function _parse_date(string $s): ?string
{
    $s = trim($s);
    if (preg_match('~^(\d{4})-(\d{1,2})-(\d{1,2})$~', $s, $m)) {
        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
    } elseif (preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})$~', $s, $m)) {
        [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
    } else {
        return null;
    }
    return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
}

/**
 * Validate both enrollment tables. Returns errors per row, a summary, name warnings, removals, and the plan to save.
 */
function _enroll_plan(array $classRows, array $studentRows): array
{
    $err = ['classes' => [], 'students' => []];
    $programs = [];
    foreach (q_all('SELECT id, code FROM programs') as $p) {
        $programs[$p['code']] = (int) $p['id'];
    }
    $staff = [];
    foreach (q_all("SELECT id, username FROM users WHERE role IN ('tutor','admin') AND is_active = 1") as $s) {
        $staff[$s['username']] = (int) $s['id'];
    }
    $existingClasses = [];
    foreach (q_all('SELECT id, name FROM classes') as $c) {
        $existingClasses[mb_strtolower($c['name'])] = (int) $c['id'];
    }

    $classes = [];
    $seen = [];
    foreach (array_values($classRows) as $i => $r) {
        $name = tag_clean((string) ($r['name'] ?? ''));
        $code = strtoupper(trim((string) ($r['program'] ?? '')));
        $start = _parse_date((string) ($r['start'] ?? ''));
        $end = _parse_date((string) ($r['end'] ?? ''));
        $sessions = trim((string) ($r['sessions'] ?? ''));
        $tutors = array_values(array_filter(array_map(fn($x) => strtolower(trim($x)), explode(',', (string) ($r['tutors'] ?? ''))), 'strlen'));
        $msgs = [];
        if ($name === '' || len($name) > 100) {
            $msgs[] = t('enroll.err_class_name');
        } elseif (isset($seen[mb_strtolower($name)])) {
            $msgs[] = t('enroll.err_duplicate');
        }
        if (!isset($programs[$code])) {
            $msgs[] = t('enroll.err_program', ['code' => $code]);
        }
        if (!$start || !$end) {
            $msgs[] = t('enroll.err_date');
        } elseif ($end < $start) {
            $msgs[] = t('enroll.err_date_order');
        }
        if (!preg_match('/^\d+$/', $sessions) || (int) $sessions < 1 || (int) $sessions > 200) {
            $msgs[] = t('enroll.err_sessions');
        }
        if (!$tutors) {
            $msgs[] = t('enroll.err_no_tutor');
        }
        foreach ($tutors as $tu) {
            if (!isset($staff[$tu])) {
                $msgs[] = t('enroll.err_tutor', ['username' => $tu]);
            }
        }
        if ($msgs) {
            $err['classes'][$i] = implode(' ', $msgs);
        }
        $seen[mb_strtolower($name)] = true;
        $classes[mb_strtolower($name)] = [
            'name' => $name, 'program_id' => $programs[$code] ?? 0, 'start' => $start, 'end' => $end, 'sessions' => (int) $sessions,
            'tutor_ids' => array_values(array_unique(array_map(fn($tu) => $staff[$tu] ?? 0, $tutors))),
            'id' => $existingClasses[mb_strtolower($name)] ?? 0,
        ];
    }

    $users = [];
    foreach (q_all('SELECT id, name, username, role FROM users') as $u) {
        $users[$u['username']] = $u;
    }
    $enroll = [];
    $newAccounts = [];
    $nameWarnings = [];
    $seenPair = [];
    foreach (array_values($studentRows) as $i => $r) {
        $name = tag_clean((string) ($r['name'] ?? ''));
        $username = strtolower(trim((string) ($r['username'] ?? '')));
        $className = tag_clean((string) ($r['class'] ?? ''));
        $key = mb_strtolower($className);
        $msgs = [];
        if ($name === '' || len($name) > 100) {
            $msgs[] = t('enroll.err_student_name');
        }
        if (!preg_match('/^[a-z0-9._]{3,30}$/', $username)) {
            $msgs[] = t('enroll.err_username', ['username' => $username]);
        } elseif (isset($users[$username]) && $users[$username]['role'] !== 'student') {
            $msgs[] = t('enroll.err_not_student', ['username' => $username]);
        }
        if (!isset($classes[$key]) && !isset($existingClasses[$key])) {
            $msgs[] = t('enroll.err_class', ['name' => $className]);
        }
        if (isset($seenPair[$username . '|' . $key])) {
            $msgs[] = t('enroll.err_duplicate');
        }
        $seenPair[$username . '|' . $key] = true;
        if ($msgs) {
            $err['students'][$i] = implode(' ', $msgs);
            continue;
        }
        if (!isset($users[$username]) && !isset($newAccounts[$username])) {
            $newAccounts[$username] = $name;
        } elseif (isset($users[$username]) && $users[$username]['name'] !== $name) {
            $nameWarnings[$username] = ['username' => $username, 'old' => $users[$username]['name'], 'new' => $name];
        }
        $enroll[] = ['username' => $username, 'class_key' => $key];
    }

    // Students currently enrolled but missing from the table will be removed.
    $keep = [];
    foreach ($enroll as $en) {
        $keep[$en['username'] . '|' . $en['class_key']] = true;
    }
    $removals = [];
    $blocked = [];
    foreach (q_all("SELECT cs.class_id, cs.user_id, u.username, u.name, c.name AS class_name,
                    (SELECT r.status FROM reports r WHERE r.class_id = cs.class_id AND r.student_id = cs.user_id) AS report_status
                    FROM class_students cs JOIN users u ON u.id = cs.user_id JOIN classes c ON c.id = cs.class_id") as $row) {
        if (!isset($keep[$row['username'] . '|' . mb_strtolower($row['class_name'])])) {
            $item = ['name' => $row['name'], 'class' => $row['class_name'], 'class_id' => (int) $row['class_id'], 'user_id' => (int) $row['user_id']];
            if ($row['report_status'] === 'released') {
                $blocked[] = $item;
            } else {
                $removals[] = $item;
            }
        }
    }

    $newClasses = count(array_filter($classes, fn($c) => !$c['id']));
    $problemRows = count($err['classes']) + count($err['students']);
    $summary = t('enroll.summary', [
        'new' => $newClasses,
        'updated' => count($classes) - $newClasses,
        'students' => count($enroll),
        'accounts' => count($newAccounts),
        'problems' => $problemRows,
    ]);
    if ($removals) {
        $summary .= ' ' . t('enroll.summary_removed', ['n' => count($removals)]);
    }
    return compact('err', 'classes', 'enroll', 'newAccounts', 'nameWarnings', 'removals', 'blocked', 'summary', 'problemRows');
}

function _enroll_input(): array
{
    $in = input();
    $c = is_array($in['classes'] ?? null) ? $in['classes'] : [];
    $s = is_array($in['students'] ?? null) ? $in['students'] : [];
    if (count($c) > 500 || count($s) > 5000) {
        abort(400);
    }
    return [$c, $s];
}

function classes_check(): void
{
    require_role('admin');
    require_once APP_DIR . '/lib/tags.php';
    [$c, $s] = _enroll_input();
    $plan = _enroll_plan($c, $s);
    json_out([
        'errors' => ['classes' => (object) $plan['err']['classes'], 'students' => (object) $plan['err']['students']],
        'summary' => $plan['summary'],
        'problems' => $plan['problemRows'],
        'nameWarnings' => array_values($plan['nameWarnings']),
        'removals' => array_map(fn($r) => ['name' => $r['name'], 'class' => $r['class']], $plan['removals']),
        'blocked' => array_map(fn($r) => ['name' => $r['name'], 'class' => $r['class']], $plan['blocked']),
    ]);
}

function classes_save(): void
{
    require_role('admin');
    require_once APP_DIR . '/lib/tags.php';
    [$c, $s] = _enroll_input();
    $plan = _enroll_plan($c, $s);
    if ($plan['problemRows'] > 0) {
        json_err(t('enroll.err_fix_first'), 422);
    }
    if ($plan['blocked']) {
        json_err(t('enroll.err_released', ['names' => implode(', ', array_map(fn($r) => $r['name'] . ' (' . $r['class'] . ')', $plan['blocked']))]), 409);
    }
    if ($plan['removals'] && empty(input()['confirm_removals'])) {
        json_err(t('enroll.confirm_needed'), 409);
    }
    $updateNames = array_flip(array_map('strval', is_array(input()['update_names'] ?? null) ? input()['update_names'] : []));

    $created = tx(function () use ($plan, $updateNames) {
        $classIds = [];
        foreach (q_all('SELECT id, name FROM classes') as $row) {
            $classIds[mb_strtolower($row['name'])] = (int) $row['id'];
        }
        foreach ($plan['classes'] as $key => $cl) {
            if ($cl['id']) {
                q('UPDATE classes SET name = ?, program_id = ?, period_start = ?, period_end = ?, total_sessions = ? WHERE id = ?', [$cl['name'], $cl['program_id'], $cl['start'], $cl['end'], $cl['sessions'], $cl['id']]);
                $id = $cl['id'];
            } else {
                q('INSERT INTO classes (program_id, name, period_start, period_end, total_sessions) VALUES (?, ?, ?, ?, ?)', [$cl['program_id'], $cl['name'], $cl['start'], $cl['end'], $cl['sessions']]);
                $id = (int) db()->lastInsertId();
            }
            $classIds[$key] = $id;
            q('DELETE FROM class_tutors WHERE class_id = ?', [$id]);
            foreach ($cl['tutor_ids'] as $tid) {
                q('INSERT INTO class_tutors (class_id, user_id) VALUES (?, ?)', [$id, $tid]);
            }
        }
        $created = [];
        foreach ($plan['newAccounts'] as $username => $name) {
            $pw = temp_password();
            q("INSERT INTO users (name, username, password_hash, role, must_change_password) VALUES (?, ?, ?, 'student', 1)", [$name, $username, password_hash($pw, PASSWORD_DEFAULT)]);
            $created[] = ['name' => $name, 'username' => $username, 'password' => $pw];
        }
        foreach ($plan['nameWarnings'] as $username => $w) {
            if (isset($updateNames[$username])) {
                q("UPDATE users SET name = ? WHERE username = ? AND role = 'student'", [$w['new'], $username]);
            }
        }
        $userIds = [];
        foreach (q_all("SELECT id, username FROM users WHERE role = 'student'") as $row) {
            $userIds[$row['username']] = (int) $row['id'];
        }
        foreach ($plan['enroll'] as $en) {
            q('INSERT IGNORE INTO class_students (class_id, user_id) VALUES (?, ?)', [$classIds[$en['class_key']], $userIds[$en['username']]]);
        }
        foreach ($plan['removals'] as $r) {
            // Drafts of removed students go too, so a re-enrolled student starts clean.
            q("DELETE rs FROM report_scores rs JOIN reports r ON r.id = rs.report_id WHERE r.class_id = ? AND r.student_id = ? AND r.status = 'draft'", [$r['class_id'], $r['user_id']]);
            q("DELETE FROM reports WHERE class_id = ? AND student_id = ? AND status = 'draft'", [$r['class_id'], $r['user_id']]);
            q('DELETE FROM class_students WHERE class_id = ? AND user_id = ?', [$r['class_id'], $r['user_id']]);
        }
        return $created;
    });
    json_out(['created' => $created, 'message' => t('enroll.saved')]);
}

/** Class detail with tabs: students, progress, report. */
function classes_show(): void
{
    $class = require_class(get_int('id'));
    $tab = in_array($_GET['tab'] ?? '', ['students', 'progress', 'report'], true) ? $_GET['tab'] : 'students';
    $class['tutors'] = q_all('SELECT u.id, u.name, u.username FROM class_tutors ct JOIN users u ON u.id = ct.user_id WHERE ct.class_id = ? ORDER BY u.name', [$class['id']]);
    $data = ['class' => $class, 'tab' => $tab];
    if ($tab === 'students') {
        $data['students'] = q_all('SELECT u.id, u.name, u.username, u.last_login_at, u.is_active FROM class_students cs JOIN users u ON u.id = cs.user_id WHERE cs.class_id = ? ORDER BY u.name', [$class['id']]);
    } elseif ($tab === 'progress') {
        require_once APP_DIR . '/lib/analytics.php';
        $data += class_progress_data($class);
        $data['scripts'] = ['js/analytics.js'];
    } else {
        require_once APP_DIR . '/lib/reports.php';
        $data += report_sheet_data($class);
        $data['scripts'] = ['js/sheet.js', 'js/report-sheet.js'];
    }
    render('classes/show', $data, $class['name']);
}
