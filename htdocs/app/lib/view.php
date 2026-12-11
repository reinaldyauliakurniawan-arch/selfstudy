<?php
declare(strict_types=1);

function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** UI text from app/lang/en.php. {name} placeholders are replaced with $vars. */
function t(string $key, array $vars = [], ?string $fallback = null): string
{
    static $lang = null;
    $lang ??= require APP_DIR . '/lang/en.php';
    $s = $lang[$key] ?? $fallback ?? $key;
    foreach ($vars as $k => $v) {
        $s = str_replace('{' . $k . '}', (string) $v, $s);
    }
    return $s;
}

/** Lang strings for JS, passed via data attribute. */
function t_many(array $keys): array
{
    $out = [];
    foreach ($keys as $k) {
        $out[$k] = t($k);
    }
    return $out;
}

function url(string $route, array $params = []): string
{
    $qs = http_build_query(['r' => $route] + $params);
    return 'index.php?' . $qs;
}

function asset(string $path): string
{
    $file = ROOT_DIR . '/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : 0;
    return 'assets/' . $path . '?v=' . $v;
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $status < 400] + $data);
    exit;
}

function json_err(string $msg, int $status = 422, array $extra = []): never
{
    json_out(['ok' => false, 'error' => $msg] + $extra, $status);
}

/** Request body for AJAX JSON posts, falls back to $_POST. */
function input(): array
{
    static $in = null;
    if ($in === null) {
        $in = $_POST;
        if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            $in = json_decode((string) file_get_contents('php://input'), true) ?: [];
        }
    }
    return $in;
}

function in_str(string $key): string
{
    $v = input()[$key] ?? '';
    return is_string($v) || is_int($v) ? trim(str_replace("\r\n", "\n", (string) $v)) : '';
}

function len(string $s): int
{
    return mb_strlen($s, 'UTF-8');
}

function in_int(string $key): ?int
{
    $v = input()[$key] ?? null;
    if ($v === null || $v === '' || !preg_match('/^-?\d+$/', (string) $v)) {
        return null;
    }
    return (int) $v;
}

function get_int(string $key): int
{
    return (int) ($_GET[$key] ?? 0);
}

function render(string $view, array $data = [], string $title = '', string $layout = 'layout'): void
{
    $data['title'] = $title;
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_DIR . "/views/$view.php";
    $content = ob_get_clean();
    if ($layout === '') {
        echo $content;
        return;
    }
    require APP_DIR . "/views/$layout.php";
}

/** Partial view, returns HTML. */
function partial(string $view, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_DIR . "/views/$view.php";
    return (string) ob_get_clean();
}

const MONTHS_LONG = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

/** 23 Nov 2026 */
function fmt_date(?string $d): string
{
    if (!$d) {
        return '—';
    }
    $ts = strtotime($d);
    return date('j', $ts) . ' ' . MONTHS_SHORT[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

/** 23 November 2026 */
function fmt_date_long(?string $d): string
{
    if (!$d) {
        return '—';
    }
    $ts = strtotime($d);
    return date('j', $ts) . ' ' . MONTHS_LONG[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

/** 23 Nov 2026, 14:05 */
function fmt_datetime(?string $d): string
{
    return $d ? fmt_date($d) . ', ' . date('H:i', strtotime($d)) : '—';
}

/** "1 September – 30 November 2026", year shown once when equal. */
function fmt_period(string $start, string $end): string
{
    $a = strtotime($start);
    $b = strtotime($end);
    $left = date('j', $a) . ' ' . MONTHS_LONG[(int) date('n', $a) - 1];
    if (date('Y', $a) !== date('Y', $b)) {
        $left .= ' ' . date('Y', $a);
    }
    return $left . ' – ' . fmt_date_long($end);
}

function fmt_duration(?int $sec): string
{
    if ($sec === null) {
        return '—';
    }
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
}

/**
 * Limited markup for question/passage/explanation text (PRD 6.2). Escapes first.
 */
function render_text(?string $s): string
{
    $s = e(str_replace(["\r\n", "\r"], "\n", trim((string) $s)));
    $s = preg_replace('~\[u:([A-E])\](.+?)\[/u\]~s', '<span class="u-mark"><u>$2</u><span class="u-label">$1</span></span>', $s);
    $s = preg_replace('~\*\*(.+?)\*\*~s', '<strong>$1</strong>', $s);
    $s = preg_replace('~(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])~s', '<em>$1</em>', $s);
    $s = preg_replace('~_{3,}~', '<span class="blank" role="img" aria-label="' . e(t('q.blank')) . '"></span>', $s);
    $paras = preg_split("~\n{2,}~", $s);
    return implode('', array_map(fn($p) => '<p>' . nl2br($p, false) . '</p>', $paras));
}

/** Reading passage with line numbers every 5 lines (PRD 6.4). */
function render_passage_lines(string $text): string
{
    $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
    // Book-style passages (short lines) keep each line unwrapped so the numbers match; pasted paragraphs still wrap.
    $fixed = max(array_map('mb_strlen', $lines)) <= 90;
    $out = '<ol class="passage-lines' . ($fixed ? ' fixed' : '') . '">';
    foreach ($lines as $i => $line) {
        $n = $i + 1;
        $num = $n % 5 === 0 ? (string) $n : '';
        $body = trim($line) === '' ? '&nbsp;' : substr(render_text($line), 3, -4);
        $out .= '<li><span class="ln" aria-hidden="true">' . $num . '</span><span class="lt">' . $body . '</span></li>';
    }
    return $out . '</ol>';
}

function logo_html(string $class = 'logo'): string
{
    $path = setting('logo_path');
    if ($path && is_file(ROOT_DIR . '/' . $path)) {
        return '<img class="' . e($class) . '" src="' . e($path) . '?v=' . filemtime(ROOT_DIR . '/' . $path) . '" alt="Just Speak">';
    }
    return '<span class="wordmark ' . e($class) . '">Just <span>Speak</span></span>';
}

/** Pagination: returns [offset, limit, page]. 25 rows per page (PRD 10.6). */
function paginate(int $total, int $per = 25): array
{
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, get_int('page') ?: 1), $pages);
    return ['offset' => ($page - 1) * $per, 'limit' => $per, 'page' => $page, 'pages' => $pages, 'total' => $total];
}

function pager_html(array $p): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $q = $_GET;
    $html = '<nav class="pager" aria-label="' . e(t('pager.label')) . '">';
    if ($p['page'] > 1) {
        $q['page'] = $p['page'] - 1;
        $html .= '<a class="btn btn-secondary btn-sm" href="index.php?' . e(http_build_query($q)) . '">' . e(t('pager.prev')) . '</a>';
    }
    $html .= '<span class="muted">' . e(t('pager.of', ['page' => $p['page'], 'pages' => $p['pages']])) . '</span>';
    if ($p['page'] < $p['pages']) {
        $q['page'] = $p['page'] + 1;
        $html .= '<a class="btn btn-secondary btn-sm" href="index.php?' . e(http_build_query($q)) . '">' . e(t('pager.next')) . '</a>';
    }
    return $html . '</nav>';
}

function icon(string $name): string
{
    static $paths = [
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'flag' => '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
        'grid' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>',
        'chevron-left' => '<path d="M15 6l-6 6 6 6"/>',
        'chevron-right' => '<path d="M9 6l6 6-6 6"/>',
        'chevron-down' => '<path d="M6 9l6 6 6-6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'up' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'down' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'alert' => '<path d="M12 3l9.5 17h-19L12 3z"/><path d="M12 10v4M12 17.5v.5"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'print' => '<path d="M7 9V3h10v6M7 17H4v-7h16v7h-3M7 14h10v7H7z"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'audio' => '<path d="M4 10v4h4l5 4V6L8 10H4zM16 9a4 4 0 010 6"/>',
        'book' => '<path d="M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2V5zM4 19a2 2 0 012-2h13"/>',
        'logout' => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . ($paths[$name] ?? '') . '</svg>';
}

/** Status pill for correct / wrong / unanswered. Never color-only (PRD 5.2.6). */
function verdict_html(?int $isCorrect, bool $answered): string
{
    if (!$answered) {
        return '<span class="verdict verdict-skip">' . icon('info') . e(t('result.unanswered_one')) . '</span>';
    }
    return $isCorrect
        ? '<span class="verdict verdict-ok">' . icon('check') . e(t('result.correct')) . '</span>'
        : '<span class="verdict verdict-bad">' . icon('x') . e(t('result.wrong')) . '</span>';
}

function empty_state(string $text, ?string $btnLabel = null, ?string $href = null): string
{
    $html = '<div class="empty"><p>' . e($text) . '</p>';
    if ($btnLabel && $href) {
        $html .= '<a class="btn btn-primary" href="' . e($href) . '">' . e($btnLabel) . '</a>';
    }
    return $html . '</div>';
}
