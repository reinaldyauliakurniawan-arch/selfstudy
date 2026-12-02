<?php
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));

if (!is_file(APP_DIR . '/config.php')) {
    http_response_code(500);
    exit('Missing app/config.php. Copy app/config.sample.php to app/config.php and fill in the database details.');
}
require APP_DIR . '/config.php';

date_default_timezone_set('Asia/Jakarta');
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
mb_internal_encoding('UTF-8');

foreach (['view', 'csrf', 'auth'] as $lib) {
    require APP_DIR . "/lib/$lib.php";
}

final class HttpError extends RuntimeException {}

function abort(int $status, string $message = ''): never
{
    throw new HttpError($message, $status);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

/** Run a prepared statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params));
    return $st;
}

function q_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function q_val(string $sql, array $params = []): mixed
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/** Placeholders for an IN (...) list. Caller must ensure $items is non-empty. */
function in_list(array $items): string
{
    return implode(',', array_fill(0, count($items), '?'));
}

function tx(callable $fn): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $r = $fn();
        $pdo->commit();
        return $r;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function setting(string $key): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (q_all('SELECT `key`, value FROM settings') as $r) {
            $cache[$r['key']] = $r['value'];
        }
    }
    return $cache[$key] ?? null;
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function start_session(): void
{
    session_name('jslms');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        // Secure only over HTTPS so local http testing still works; production is HTTPS-only via .htaccess.
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

set_exception_handler(function (Throwable $e): void {
    $status = $e instanceof HttpError ? $e->getCode() : 500;
    if ($status >= 500) {
        error_log((string) $e);
    }
    if (!headers_sent()) {
        http_response_code($status);
    }
    $msg = ($e instanceof HttpError && $e->getMessage() !== '') ? $e->getMessage() : t('error.' . $status, [], t('error.500'));
    if (is_ajax()) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['ok' => false, 'error' => $msg]);
        return;
    }
    $debug = APP_DEBUG && $status >= 500 ? (string) $e : '';
    try {
        render('errors/error', ['status' => $status, 'message' => $msg, 'debug' => $debug], t('error.title'));
    } catch (Throwable $inner) {
        error_log((string) $inner);
        echo e($msg);
    }
});
