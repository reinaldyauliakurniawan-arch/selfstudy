<?php
declare(strict_types=1);

const CERT_COLORS = ['ink', 'green-700', 'green-800', 'muted', 'lime-800', 'brand-green', 'white'];
const CERT_FIXED_TEXT = ['title', 'title_sub', 'subtitle', 'label_left', 'label_right'];

/** Default layout from PRD 7.4. x/y = anchor in % of canvas, size in px on the 1123×794 canvas. */
function cert_default_fields(): array
{
    $f = fn(int $vis, float $x, float $y, int $size, int $weight, string $color, string $align, float $mw, array $extra = []) =>
        ['visible' => $vis, 'x' => $x, 'y' => $y, 'size' => $size, 'weight' => $weight, 'color' => $color, 'align' => $align, 'max_width' => $mw] + $extra;
    return [
        'logo' => $f(1, 44.5, 11, 40, 700, 'ink', 'left', 25),
        'title' => $f(1, 44.5, 22.5, 64, 800, 'ink', 'left', 50, ['text' => 'CERTIFICATE', 'letter_spacing' => 0.03, 'line_height' => 1]),
        'title_sub' => $f(1, 44.5, 29.5, 22, 600, 'green-700', 'left', 50, ['text' => 'OF COMPLETION', 'letter_spacing' => 0.32]),
        'subtitle' => $f(1, 44.5, 41.5, 16, 400, 'muted', 'left', 48, ['text' => 'This certificate is proudly presented to']),
        'student_name' => $f(1, 44.5, 50.5, 52, 700, 'green-700', 'left', 48),
        'certificate_text' => $f(1, 44.5, 63, 18, 400, 'ink', 'left', 48, ['line_height' => 1.45, 'wrap' => 1]),
        'program_name' => $f(0, 44.5, 66, 16, 600, 'ink', 'left', 48),
        'period' => $f(1, 44.5, 70.5, 15, 400, 'muted', 'left', 48),
        'tutor_names' => $f(1, 55.3, 80.8, 16, 600, 'ink', 'center', 21),
        'label_left' => $f(1, 55.3, 87.5, 12, 400, 'muted', 'center', 21, ['text' => 'Tutor']),
        'issue_date' => $f(1, 82.1, 80.8, 16, 600, 'ink', 'center', 21),
        'label_right' => $f(1, 82.1, 87.5, 12, 400, 'muted', 'center', 21, ['text' => 'Date of issue']),
        'certificate_number' => $f(1, 44.5, 94.5, 11, 400, 'muted', 'left', 48, ['letter_spacing' => 0.04]),
    ];
}

function cert_design(): array
{
    $row = q_one('SELECT background_path, fields FROM certificate_design WHERE id = 1');
    $defaults = cert_default_fields();
    $fields = $row ? (json_decode((string) $row['fields'], true) ?: []) : [];
    foreach ($defaults as $k => $d) {
        $fields[$k] = array_merge($d, $fields[$k] ?? []);
    }
    return ['background' => $row['background_path'] ?? 'assets/brand/certificate-bg.png', 'fields' => array_intersect_key($fields, $defaults)];
}

/** Values for each field. $d keys: student_name, certificate_text, program_name, period, tutors (array), issue_date, number */
function cert_values(array $d, array $fields): array
{
    $tutorLabel = $fields['label_left']['text'] ?? 'Tutor';
    if (count($d['tutors']) > 1 && $tutorLabel === 'Tutor') {
        $tutorLabel = 'Tutors';
    }
    return [
        'logo' => '',
        'title' => $fields['title']['text'] ?? '',
        'title_sub' => $fields['title_sub']['text'] ?? '',
        'subtitle' => $fields['subtitle']['text'] ?? '',
        'student_name' => $d['student_name'],
        'certificate_text' => $d['certificate_text'],
        'program_name' => $d['program_name'],
        'period' => $d['period'],
        'tutor_names' => implode(', ', $d['tutors']),
        'label_left' => $tutorLabel,
        'issue_date' => $d['issue_date'],
        'label_right' => $fields['label_right']['text'] ?? '',
        'certificate_number' => 'Certificate No. ' . $d['number'],
    ];
}

function cert_field_style(array $f): string
{
    $tx = ['left' => '0', 'center' => '-50%', 'right' => '-100%'][$f['align']] ?? '0';
    $color = in_array($f['color'], CERT_COLORS, true) ? $f['color'] : 'ink';
    $s = sprintf(
        'left:%s%%;top:%s%%;transform:translate(%s,-50%%);font-size:%dpx;font-weight:%d;color:var(--%s);text-align:%s;max-width:%s%%;',
        (float) $f['x'], (float) $f['y'], $tx, (int) $f['size'], (int) $f['weight'], $color, $f['align'], (float) $f['max_width']
    );
    if (!empty($f['letter_spacing'])) {
        $s .= 'letter-spacing:' . (float) $f['letter_spacing'] . 'em;';
    }
    if (!empty($f['line_height'])) {
        $s .= 'line-height:' . (float) $f['line_height'] . ';';
    }
    if (!empty($f['wrap'])) {
        $s .= 'width:' . (float) $f['max_width'] . '%;';
    }
    return $s;
}

/** Full certificate markup at 1123×794. Shrink-to-fit runs in cert.js. */
function cert_html(array $data, ?array $design = null, bool $editor = false): string
{
    $design ??= cert_design();
    $vals = cert_values($data, $design['fields']);
    $bgFile = ROOT_DIR . '/' . $design['background'];
    $bg = is_file($bgFile) ? $design['background'] . '?v=' . filemtime($bgFile) : '';
    $html = '<div class="cert" data-cert>';
    if ($bg) {
        $html .= '<img class="cert-bg" src="' . e($bg) . '" alt="">';
    }
    foreach ($design['fields'] as $key => $f) {
        if (!$f['visible'] && !$editor) {
            continue;
        }
        $cls = 'f' . (!empty($f['wrap']) ? ' wrap' : '') . (!$f['visible'] ? ' hidden-field' : '');
        $attrs = ' data-field="' . e($key) . '" data-size="' . (int) $f['size'] . '"';
        if ($editor) {
            $attrs .= ' tabindex="0" role="button" aria-label="' . e(t('cert.field.' . $key)) . '"';
        }
        $inner = $key === 'logo'
            ? str_replace('<img ', '<img style="height:' . (int) $f['size'] . 'px" ', logo_html('logo'))
            : e($vals[$key]);
        $html .= '<div class="' . $cls . '"' . $attrs . ' style="' . e(cert_field_style($f)) . '">' . $inner . '</div>';
    }
    return $html . '</div>';
}

/** Sample data for the editor preview (PRD 7.4). */
function cert_sample_data(): array
{
    return [
        'student_name' => 'Muhammad Rizky Pratama Wijayakusuma Hadiningrat',
        'certificate_text' => 'has successfully completed the General English Program',
        'program_name' => 'General English',
        'period' => '1 September – 30 November 2026',
        'tutors' => ['Budi Santoso', 'Sari Wulandari'],
        'issue_date' => '23 November 2026',
        'number' => 'JS-GE-2611-0012-SR',
    ];
}

/** Initials for the certificate number: first letter of first word + first letter of last word (PRD 7.4). */
function cert_initials(string $name): string
{
    $ascii = $name;
    if (function_exists('transliterator_transliterate')) {
        $ascii = (string) transliterator_transliterate('Any-Latin; Latin-ASCII', $ascii);
    } else {
        $ascii = (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $ascii);
    }
    $words = array_values(array_filter(array_map(
        fn($w) => preg_replace('/[^A-Z]/', '', strtoupper($w)),
        preg_split('/\s+/', trim($ascii)) ?: []
    ), fn($w) => $w !== ''));
    if (!$words) {
        return 'XX';
    }
    if (count($words) === 1) {
        return str_pad(substr($words[0], 0, 2), 2, 'X');
    }
    return $words[0][0] . $words[count($words) - 1][0];
}

/** Allocate the next certificate number. Must run inside a transaction. */
function cert_next_number(int $programId, string $programCode, string $studentName): string
{
    $year = (int) date('Y');
    q('INSERT IGNORE INTO certificate_sequences (program_id, year, last_number) VALUES (?, ?, 0)', [$programId, $year]);
    $last = (int) q_val('SELECT last_number FROM certificate_sequences WHERE program_id = ? AND year = ? FOR UPDATE', [$programId, $year]);
    $next = $last + 1;
    q('UPDATE certificate_sequences SET last_number = ? WHERE program_id = ? AND year = ?', [$next, $programId, $year]);
    return sprintf('JS-%s-%s-%04d-%s', $programCode, date('ym'), $next, cert_initials($studentName));
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    // Self-check: php -d zend.assertions=1 app/lib/certificate.php
    ini_set('assert.exception', '1');
    assert(cert_initials('Siti Rahmawati') === 'SR');
    assert(cert_initials('Muhammad Rizky Pratama') === 'MP');
    assert(cert_initials('Ayu') === 'AY');
    assert(cert_initials('Ðorđe Šimić') === 'DS');
    assert(cert_initials('李') === 'LI' || cert_initials('李') === 'XX');
    assert(cert_initials('123') === 'XX');
    echo "certificate.php self-check passed\n";
}
