<?php
declare(strict_types=1);

function users_index(): void
{
    require_role('admin');
    $role = in_array($_GET['role'] ?? '', ['admin', 'tutor', 'student'], true) ? $_GET['role'] : '';
    $search = trim((string) ($_GET['q'] ?? ''));
    $where = '1=1';
    $params = [];
    if ($role) {
        $where .= ' AND role = ?';
        $params[] = $role;
    }
    if ($search !== '') {
        $where .= ' AND (name LIKE ? OR username LIKE ?)';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    $p = paginate((int) q_val("SELECT COUNT(*) FROM users WHERE $where", $params));
    $rows = q_all("SELECT id, name, username, role, is_active, must_change_password, last_login_at FROM users WHERE $where ORDER BY name LIMIT {$p['limit']} OFFSET {$p['offset']}", $params);
    $tempCount = (int) q_val("SELECT COUNT(*) FROM users WHERE $where AND must_change_password = 1 AND is_active = 1 AND id <> ?", [...$params, uid()]);
    $creds = $_SESSION['new_creds'] ?? [];
    unset($_SESSION['new_creds']);
    render('users/index', compact('rows', 'p', 'role', 'search', 'creds', 'tempCount'), t('nav.users'));
}

/** Bulk reset for accounts still on a temporary password (the admin lost the list). */
function users_reset_temp(): void
{
    require_role('admin');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        abort(405);
    }
    $role = in_array(in_str('role'), ['admin', 'tutor', 'student'], true) ? in_str('role') : '';
    $search = in_str('q');
    $where = 'must_change_password = 1 AND is_active = 1 AND id <> ?';
    $params = [uid()];
    if ($role) {
        $where .= ' AND role = ?';
        $params[] = $role;
    }
    if ($search !== '') {
        $where .= ' AND (name LIKE ? OR username LIKE ?)';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    // shortcut: 150 per click keeps bcrypt hashing under the host's 30 s limit; click again for the rest.
    $users = q_all("SELECT id, name, username FROM users WHERE $where ORDER BY name LIMIT 150", $params);
    $creds = [];
    foreach ($users as $u) {
        $pw = temp_password();
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        q('DELETE FROM login_attempts WHERE username = ?', [$u['username']]);
        $creds[] = ['name' => $u['name'], 'username' => $u['username'], 'password' => $pw];
    }
    $_SESSION['new_creds'] = $creds;
    flash('success', t('users.reset_temp_done', ['n' => count($creds)]));
    redirect('users/index', array_filter(['role' => $role, 'q' => $search]));
}

function _users_validate(string $name, string $username): array
{
    $errors = [];
    if ($name === '' || len($name) > 100) {
        $errors['name'] = t('users.err_name');
    }
    if (!preg_match('/^[a-z0-9._]{3,30}$/', $username)) {
        $errors['username'] = t('users.err_username');
    } elseif (q_val('SELECT 1 FROM users WHERE username = ?', [$username])) {
        $errors['username'] = t('users.err_username_taken');
    }
    return $errors;
}

function users_create(): void
{
    require_role('admin');
    $name = in_str('name');
    $username = strtolower(in_str('username'));
    $role = in_str('role');
    $errors = _users_validate($name, $username);
    if (!in_array($role, ['admin', 'tutor', 'student'], true)) {
        $errors['role'] = t('users.err_role');
    }
    if ($errors) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_old'] = compact('name', 'username', 'role');
        redirect('users/index', ['add' => 1]);
    }
    $pw = temp_password();
    q('INSERT INTO users (name, username, password_hash, role, must_change_password) VALUES (?, ?, ?, ?, 1)', [$name, $username, password_hash($pw, PASSWORD_DEFAULT), $role]);
    $_SESSION['new_creds'] = [['name' => $name, 'username' => $username, 'password' => $pw]];
    flash('success', t('users.created'));
    redirect('users/index');
}

function users_reset(): void
{
    require_role('admin');
    $id = in_int('id') ?? 0;
    $u = q_one('SELECT id, name, username FROM users WHERE id = ?', [$id]) ?? abort(404);
    if ($id === uid()) {
        abort(400, t('users.err_self_reset'));
    }
    $pw = temp_password();
    q('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
    q('DELETE FROM login_attempts WHERE username = ?', [$u['username']]);
    $_SESSION['new_creds'] = [['name' => $u['name'], 'username' => $u['username'], 'password' => $pw]];
    flash('success', t('users.reset_done', ['name' => $u['name']]));
    redirect('users/index');
}

function users_toggle(): void
{
    require_role('admin');
    $id = in_int('id') ?? 0;
    $u = q_one('SELECT id, name, is_active FROM users WHERE id = ?', [$id]) ?? abort(404);
    if ($id === uid()) {
        abort(400, t('users.err_self_deactivate'));
    }
    q('UPDATE users SET is_active = ? WHERE id = ?', [$u['is_active'] ? 0 : 1, $id]);
    flash('success', t($u['is_active'] ? 'users.deactivated' : 'users.activated', ['name' => $u['name']]));
    redirect('users/index', array_filter(['role' => $_GET['role'] ?? '']));
}
