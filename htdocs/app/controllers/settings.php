<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/certificate.php';

const UPLOAD_MAX = 3 * 1024 * 1024;

/**
 * Validate and store an uploaded image (PRD 3.4). Returns the web path or throws a user message.
 * $allowSvg only for the logo; SVG is cleaned of scripts and on* attributes.
 */
function _upload_image(string $field, bool $allowSvg, ?array $minSize = null): string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException(t('upload.err_none'));
    }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > UPLOAD_MAX || $f['size'] === 0) {
        throw new RuntimeException(t('upload.err_size'));
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = match ($mime) {
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/svg+xml', 'text/xml', 'application/xml', 'text/plain' => $allowSvg && str_ends_with(strtolower($f['name']), '.svg') ? 'svg' : null,
        default => null,
    };
    if (!$ext) {
        throw new RuntimeException(t($allowSvg ? 'upload.err_type_logo' : 'upload.err_type'));
    }
    $content = null;
    if ($ext === 'svg') {
        $content = _clean_svg((string) file_get_contents($f['tmp_name']));
        if ($content === null) {
            throw new RuntimeException(t('upload.err_svg'));
        }
    } else {
        $size = @getimagesize($f['tmp_name']);
        if (!$size) {
            throw new RuntimeException(t('upload.err_type'));
        }
        if ($minSize && ($size[0] < $minSize[0] || $size[1] < $minSize[1] || $size[0] <= $size[1])) {
            throw new RuntimeException(t('upload.err_bg_size'));
        }
    }
    $name = 'uploads/' . bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = ROOT_DIR . '/' . $name;
    $ok = $content !== null ? file_put_contents($dest, $content) !== false : move_uploaded_file($f['tmp_name'], $dest);
    if (!$ok) {
        throw new RuntimeException(t('upload.err_save'));
    }
    return $name;
}

/** Strip scripts, event handlers, external/JS links and foreignObject from an SVG. Null if not an SVG. */
function _clean_svg(string $svg): ?string
{
    if (stripos($svg, '<!ENTITY') !== false) {
        return null;
    }
    $dom = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $ok = $dom->loadXML($svg, LIBXML_NONET);
    libxml_use_internal_errors($prev);
    if (!$ok || strtolower($dom->documentElement->localName ?? '') !== 'svg') {
        return null;
    }
    $xp = new DOMXPath($dom);
    foreach (iterator_to_array($xp->query('//*[local-name()="script" or local-name()="foreignObject" or local-name()="iframe" or local-name()="embed" or local-name()="object"]')) as $n) {
        $n->parentNode->removeChild($n);
    }
    foreach (iterator_to_array($xp->query('//@*')) as $attr) {
        $name = strtolower($attr->nodeName);
        $val = strtolower(preg_replace('/\s+/', '', $attr->nodeValue));
        if (str_starts_with($name, 'on') || ((str_ends_with($name, 'href') || $name === 'src') && !str_starts_with($val, '#') && !str_starts_with($val, 'data:image/'))) {
            $attr->ownerElement->removeAttributeNode($attr);
        }
    }
    return $dom->saveXML($dom->documentElement);
}

function _settings_render(string $tab, array $data, string $titleKey): void
{
    $data['settingsTab'] = $tab;
    render('settings/' . $tab, $data, t($titleKey));
}

function settings_general(): void
{
    require_role('admin');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!empty($_POST['reset'])) {
            $default = null;
            foreach (['logo.svg', 'logo.png'] as $f) {
                if (is_file(ROOT_DIR . '/assets/brand/' . $f)) {
                    $default = 'assets/brand/' . $f;
                    break;
                }
            }
            q("INSERT INTO settings (`key`, value) VALUES ('logo_path', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)", [$default]);
            flash('success', t('settings.logo_reset'));
        } else {
            try {
                $path = _upload_image('logo', true);
                q("INSERT INTO settings (`key`, value) VALUES ('logo_path', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)", [$path]);
                flash('success', t('settings.logo_saved'));
            } catch (RuntimeException $e) {
                flash('error', $e->getMessage());
            }
        }
        redirect('settings/general');
    }
    _settings_render('general', [], 'settings.general');
}

function settings_bands(): void
{
    require_role('admin');
    $errors = [];
    $bands = q_all('SELECT min_score, max_score, label, meaning FROM score_bands ORDER BY min_score DESC');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $rows = [];
        foreach (is_array($_POST['bands'] ?? null) ? $_POST['bands'] : [] as $b) {
            $min = trim((string) ($b['min'] ?? ''));
            $max = trim((string) ($b['max'] ?? ''));
            $label = trim((string) ($b['label'] ?? ''));
            $meaning = trim((string) ($b['meaning'] ?? ''));
            if ($min === '' && $max === '' && $label === '' && $meaning === '') {
                continue;
            }
            $rows[] = ['min_score' => $min, 'max_score' => $max, 'label' => $label, 'meaning' => $meaning];
        }
        $errors = _bands_errors($rows);
        if (!$errors) {
            tx(function () use ($rows) {
                q('DELETE FROM score_bands');
                foreach ($rows as $r) {
                    q('INSERT INTO score_bands (min_score, max_score, label, meaning) VALUES (?, ?, ?, ?)', [(int) $r['min_score'], (int) $r['max_score'], $r['label'], $r['meaning']]);
                }
            });
            flash('success', t('bands.saved'));
            redirect('settings/bands');
        }
        $bands = $rows;
    }
    _settings_render('bands', ['bands' => $bands, 'errors' => $errors], 'settings.bands');
}

/** Ranges must cover 0–100 with no gaps and no overlaps (PRD 7.3). */
function _bands_errors(array $rows): array
{
    $e = [];
    if (!$rows) {
        return [t('bands.err_empty')];
    }
    foreach ($rows as $i => $r) {
        $n = $i + 1;
        if (!preg_match('/^\d+$/', (string) $r['min_score']) || !preg_match('/^\d+$/', (string) $r['max_score']) || (int) $r['min_score'] > 100 || (int) $r['max_score'] > 100) {
            $e[] = t('bands.err_number', ['n' => $n]);
            continue;
        }
        if ((int) $r['min_score'] > (int) $r['max_score']) {
            $e[] = t('bands.err_order', ['n' => $n]);
        }
        if ($r['label'] === '' || len($r['label']) > 40) {
            $e[] = t('bands.err_label', ['n' => $n]);
        }
        if ($r['meaning'] === '' || len($r['meaning']) > 300) {
            $e[] = t('bands.err_meaning', ['n' => $n]);
        }
    }
    if ($e) {
        return $e;
    }
    usort($rows, fn($a, $b) => (int) $a['min_score'] <=> (int) $b['min_score']);
    $expect = 0;
    foreach ($rows as $r) {
        if ((int) $r['min_score'] > $expect) {
            $e[] = t('bands.err_gap', ['from' => $expect, 'to' => (int) $r['min_score'] - 1]);
        } elseif ((int) $r['min_score'] < $expect) {
            $e[] = t('bands.err_overlap', ['a' => $r['label'], 'score' => (int) $r['min_score']]);
        }
        $expect = max($expect, (int) $r['max_score'] + 1);
    }
    if ($expect <= 100) {
        $e[] = t('bands.err_gap', ['from' => $expect, 'to' => 100]);
    }
    return $e;
}

function settings_certificate(): void
{
    require_role('admin');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!empty($_POST['reset_bg'])) {
            q('UPDATE certificate_design SET background_path = ? WHERE id = 1', ['assets/brand/certificate-bg.png']);
            flash('success', t('cert.bg_reset'));
        } else {
            try {
                $path = _upload_image('background', false, [1754, 1240]);
                q('INSERT INTO certificate_design (id, background_path, fields) VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE background_path = VALUES(background_path)', [$path, json_encode(cert_default_fields())]);
                flash('success', t('cert.bg_saved'));
            } catch (RuntimeException $e) {
                flash('error', $e->getMessage());
            }
        }
        redirect('settings/certificate');
    }
    $design = cert_design();
    _settings_render('certificate', ['design' => $design, 'defaults' => cert_default_fields(), 'scripts' => ['js/cert.js', 'js/cert-designer.js']], 'settings.certificate');
}

/** Save field layout from the designer (AJAX). */
function settings_certificate_fields(): void
{
    require_role('admin');
    $in = input()['fields'] ?? null;
    if (!is_array($in)) {
        json_err(t('error.400'), 400);
    }
    $defaults = cert_default_fields();
    $clean = [];
    foreach ($defaults as $key => $d) {
        $f = is_array($in[$key] ?? null) ? $in[$key] : [];
        $c = $d;
        $c['visible'] = !empty($f['visible']) ? 1 : 0;
        $c['x'] = round(max(0, min(100, (float) ($f['x'] ?? $d['x']))), 2);
        $c['y'] = round(max(0, min(100, (float) ($f['y'] ?? $d['y']))), 2);
        $c['size'] = max(8, min(120, (int) ($f['size'] ?? $d['size'])));
        $c['weight'] = in_array((int) ($f['weight'] ?? 0), [400, 600, 700, 800], true) ? (int) $f['weight'] : $d['weight'];
        $c['color'] = in_array($f['color'] ?? '', CERT_COLORS, true) ? $f['color'] : $d['color'];
        $c['align'] = in_array($f['align'] ?? '', ['left', 'center', 'right'], true) ? $f['align'] : $d['align'];
        $c['max_width'] = round(max(5, min(100, (float) ($f['max_width'] ?? $d['max_width']))), 2);
        if (in_array($key, CERT_FIXED_TEXT, true)) {
            $text = trim((string) ($f['text'] ?? $d['text']));
            if ($text === '' || len($text) > 120) {
                json_err(t('cert.err_text', ['field' => t('cert.field.' . $key)]), 422);
            }
            $c['text'] = $text;
        }
        $clean[$key] = $c;
    }
    q('INSERT INTO certificate_design (id, background_path, fields) VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE fields = VALUES(fields)', ['assets/brand/certificate-bg.png', json_encode($clean)]);
    json_out(['message' => t('cert.saved')]);
}

function settings_toefl(): void
{
    require_role('admin');
    $rows = [];
    $table = [];
    foreach (q_all('SELECT section_type, raw, scaled FROM toefl_conversion') as $r) {
        $table[(int) $r['raw']][$r['section_type']] = (int) $r['scaled'];
    }
    for ($raw = 0; $raw <= 50; $raw++) {
        $rows[] = ['raw' => $raw, 'listening' => $table[$raw]['listening'] ?? '', 'structure' => $raw <= 40 ? ($table[$raw]['structure'] ?? '') : '', 'reading' => $table[$raw]['reading'] ?? ''];
    }
    _settings_render('toefl', ['rows' => $rows, 'scripts' => ['js/sheet.js']], 'settings.toefl');
}

function settings_toefl_save(): void
{
    require_role('admin');
    require_once APP_DIR . '/lib/scoring.php';
    $rows = is_array(input()['rows'] ?? null) ? input()['rows'] : [];
    $limits = ['listening' => [31, 68], 'structure' => [31, 68], 'reading' => [31, 67]];
    $vals = [];
    foreach ($rows as $r) {
        $raw = (int) ($r['raw'] ?? -1);
        foreach ($limits as $type => [$lo, $hi]) {
            if ($raw < 0 || $raw > TOEFL_STANDARD[$type]) {
                continue;
            }
            $v = trim((string) ($r[$type] ?? ''));
            if (!preg_match('/^\d+$/', $v) || (int) $v < $lo || (int) $v > $hi) {
                json_err(t('toefl.err_value', ['section' => t('tests.stype_' . $type), 'raw' => $raw, 'lo' => $lo, 'hi' => $hi]), 422);
            }
            $vals[$type][$raw] = (int) $v;
        }
    }
    foreach (TOEFL_STANDARD as $type => $n) {
        if (count($vals[$type] ?? []) !== $n + 1) {
            json_err(t('toefl.err_missing'), 422);
        }
    }
    tx(function () use ($vals) {
        foreach ($vals as $type => $list) {
            foreach ($list as $raw => $scaled) {
                q('INSERT INTO toefl_conversion (section_type, raw, scaled) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE scaled = VALUES(scaled)', [$type, $raw, $scaled]);
            }
        }
    });
    json_out(['message' => t('toefl.saved')]);
}

function settings_tags(): void
{
    require_role('admin');
    require_once APP_DIR . '/lib/tags.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $op = in_str('op');
        $id = in_int('id') ?? 0;
        $tag = q_one('SELECT * FROM skill_tags WHERE id = ?', [$id]) ?? abort(404);
        if ($op === 'rename') {
            $name = tag_clean(in_str('name'));
            $other = q_val('SELECT id FROM skill_tags WHERE name = ? AND id <> ?', [$name, $id]);
            if ($name === '' || len($name) > 60) {
                flash('error', t('tags.err_name'));
            } elseif ($other) {
                flash('error', t('tags.err_exists', ['name' => $name]));
            } else {
                q('UPDATE skill_tags SET name = ? WHERE id = ?', [$name, $id]);
                flash('success', t('tags.renamed'));
            }
        } elseif ($op === 'merge') {
            $target = in_int('target') ?? 0;
            if ($target === $id || !q_val('SELECT 1 FROM skill_tags WHERE id = ?', [$target])) {
                flash('error', t('tags.err_target'));
            } else {
                tx(function () use ($id, $target) {
                    q('INSERT IGNORE INTO question_skill_tags (question_id, skill_tag_id) SELECT question_id, ? FROM question_skill_tags WHERE skill_tag_id = ?', [$target, $id]);
                    q('DELETE FROM question_skill_tags WHERE skill_tag_id = ?', [$id]);
                    q('INSERT IGNORE INTO cognitive_param_skill_tags (param_id, skill_tag_id) SELECT param_id, ? FROM cognitive_param_skill_tags WHERE skill_tag_id = ?', [$target, $id]);
                    q('DELETE FROM cognitive_param_skill_tags WHERE skill_tag_id = ?', [$id]);
                    q('DELETE FROM skill_tags WHERE id = ?', [$id]);
                });
                flash('success', t('tags.merged', ['from' => $tag['name']]));
            }
        }
        redirect('settings/tags');
    }
    $tags = q_all('SELECT st.id, st.name, (SELECT COUNT(*) FROM question_skill_tags x WHERE x.skill_tag_id = st.id) AS n FROM skill_tags st ORDER BY st.name');
    _settings_render('tags', ['tags' => $tags], 'settings.tags');
}
