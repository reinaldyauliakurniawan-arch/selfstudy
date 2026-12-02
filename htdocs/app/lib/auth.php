<?php
declare(strict_types=1);

function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = q_one('SELECT id, name, username, role, must_change_password FROM users WHERE id = ? AND is_active = 1', [$_SESSION['uid']]);
            if (!$u) {
                $_SESSION = [];
            }
        }
    }
    return $u;
}

function uid(): int
{
    return (int) (user()['id'] ?? 0);
}

function role(): string
{
    return user()['role'] ?? '';
}

function is_admin(): bool
{
    return role() === 'admin';
}

function require_login(): array
{
    $u = user();
    if (!$u) {
        if (is_ajax()) {
            abort(401, t('error.401'));
        }
        redirect('auth/login');
    }
    return $u;
}

/** Allow only the listed roles. */
function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        abort(403);
    }
    return $u;
}

/** Staff = tutor or admin. */
function require_staff(): array
{
    return require_role('tutor', 'admin');
}

const LOGIN_MAX_FAILS = 5;
const LOGIN_WINDOW_MIN = 15;

function login_is_locked(string $username): bool
{
    $n = (int) q_val(
        'SELECT COUNT(*) FROM login_attempts WHERE username = ? AND attempted_at > ?',
        [$username, date('Y-m-d H:i:s', time() - LOGIN_WINDOW_MIN * 60)]
    );
    return $n >= LOGIN_MAX_FAILS;
}

function login_record_fail(string $username): void
{
    q('INSERT INTO login_attempts (username, ip, attempted_at) VALUES (?, ?, ?)', [$username, substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45), now()]);
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int) $u['id']];
    q('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $u['id']]);
    q('DELETE FROM login_attempts WHERE username = ?', [$u['username']]);
}

function temp_password(): string
{
    // No look-alike characters (0/O, 1/l/I) so it can be read aloud or copied by hand.
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $s = '';
    for ($i = 0; $i < 10; $i++) {
        $s .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $s;
}

/** Class ids the current tutor teaches. Admin gets null = all. */
function my_class_ids(): ?array
{
    if (is_admin()) {
        return null;
    }
    return array_map('intval', q('SELECT class_id FROM class_tutors WHERE user_id = ?', [uid()])->fetchAll(PDO::FETCH_COLUMN));
}

/** 404 if the class doesn't exist, 403 if the tutor doesn't teach it. */
function require_class(int $classId): array
{
    require_staff();
    $c = q_one('SELECT c.*, p.name AS program_name, p.code AS program_code, p.certificate_text
                FROM classes c JOIN programs p ON p.id = c.program_id WHERE c.id = ?', [$classId]);
    if (!$c) {
        abort(404);
    }
    if (!is_admin() && !q_val('SELECT 1 FROM class_tutors WHERE class_id = ? AND user_id = ?', [$classId, uid()])) {
        abort(403);
    }
    return $c;
}

/** Staff access to one student's data: admin always, tutor only for students in their classes. */
function require_student_access(int $studentId): array
{
    require_staff();
    $s = q_one("SELECT id, name, username FROM users WHERE id = ? AND role = 'student'", [$studentId]);
    if (!$s) {
        abort(404);
    }
    if (!is_admin() && !q_val(
        'SELECT 1 FROM class_students cs JOIN class_tutors ct ON ct.class_id = cs.class_id WHERE cs.user_id = ? AND ct.user_id = ? LIMIT 1',
        [$studentId, uid()]
    )) {
        abort(403);
    }
    return $s;
}
