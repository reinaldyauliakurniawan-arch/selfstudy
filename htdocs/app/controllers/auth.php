<?php
declare(strict_types=1);

function auth_login(): void
{
    if (user()) {
        redirect('home/index');
    }
    $error = '';
    $username = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = strtolower(in_str('username'));
        $password = (string) ($_POST['password'] ?? '');
        if (login_is_locked($username)) {
            $error = t('login.locked');
        } else {
            $u = q_one('SELECT id, username, password_hash, is_active FROM users WHERE username = ?', [$username]);
            if ($u && $u['is_active'] && password_verify($password, $u['password_hash'])) {
                login_user($u);
                redirect('home/index');
            }
            login_record_fail($username);
            $error = t('login.failed');
        }
    }
    render('auth/login', ['error' => $error, 'username' => $username, 'bare' => true], t('login.title'));
}

function auth_logout(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        abort(405);
    }
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('auth/login');
}

function auth_password(): void
{
    $u = require_login();
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $current = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');
        $hash = (string) q_val('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
        $forced = (bool) $u['must_change_password']; // just logged in with the temporary password
        if (!$forced && !password_verify($current, $hash)) {
            $errors['current'] = t('pw.err_current');
        }
        if (mb_strlen($new) < 8) {
            $errors['new'] = t('pw.err_short');
        } elseif (mb_strlen($new) > 72) {
            $errors['new'] = t('pw.err_long');
        } elseif (password_verify($new, $hash)) {
            $errors['new'] = t('pw.err_same');
        }
        if ($new !== $confirm) {
            $errors['confirm'] = t('pw.err_match');
        }
        if (!$errors) {
            q('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            flash('success', t('pw.saved'));
            redirect('home/index');
        }
    }
    render('auth/password', ['errors' => $errors, 'forced' => (bool) $u['must_change_password'], 'bare' => (bool) $u['must_change_password']], t('pw.title'));
}
