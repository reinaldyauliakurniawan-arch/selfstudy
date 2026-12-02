<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

start_session();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

$route = $_GET['r'] ?? 'home/index';
// Leading letter only, so internal helpers named _foo() can never be called from a URL.
if (!is_string($route) || !preg_match('~^([a-z]+)/([a-z][a-z_]*)$~', $route, $m)) {
    abort(404);
}
[, $controller, $action] = $m;
$file = APP_DIR . "/controllers/$controller.php";
if (!is_file($file)) {
    abort(404);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
}

// Accounts with a temporary password must set a new one before anything else.
if (user() && user()['must_change_password'] && $controller !== 'auth') {
    redirect('auth/password');
}

require $file;
$fn = $controller . '_' . $action;
if (!function_exists($fn)) {
    abort(404);
}
$fn();
