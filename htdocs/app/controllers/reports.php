<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/reports.php';

/** Staff: class + student must match and the student must be enrolled. */
function _report_target(): array
{
    $class = require_class(in_int('class_id') ?? 0);
    $sid = in_int('student_id') ?? 0;
    if (!q_val('SELECT 1 FROM class_students WHERE class_id = ? AND user_id = ?', [$class['id'], $sid])) {
        abort(404);
    }
    return [$class, $sid];
}

function _touch_report(int $reportId): void
{
    q("UPDATE reports SET updated_by = ?, updated_at = NOW(), edited_after_release_at = IF(status = 'released', NOW(), edited_after_release_at) WHERE id = ?", [uid(), $reportId]);
}

/** Autosave one cell of the fill table (PRD 7.5). Returns the fresh row. */
function reports_cell(): void
{
    [$class, $sid] = _report_target();
    $params = class_params((int) $class['program_id']);
    $field = in_str('field');
    $raw = in_str('value');
    tx(function () use ($class, $sid, $params, $field, $raw) {
        $rid = report_id_for((int) $class['id'], $sid);
        q('SELECT id FROM reports WHERE id = ? FOR UPDATE', [$rid]);
        if (preg_match('/^p(\d+)$/', $field, $m)) {
            $pid = (int) $m[1];
            $param = null;
            foreach ($params as $p) {
                if ((int) $p['id'] === $pid) {
                    $param = $p;
                }
            }
            if (!$param) {
                abort(400);
            }
            if ($raw === '') {
                q('DELETE FROM report_scores WHERE report_id = ? AND param_id = ?', [$rid, $pid]);
            } else {
                if (!preg_match('/^\d{1,3}$/', $raw) || (int) $raw > 100) {
                    json_err(t('report.err_score'), 422);
                }
                $band = band_for((int) $raw);
                q('INSERT INTO report_scores (report_id, param_id, score, param_name, band_label, band_meaning) VALUES (?, ?, ?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE score = VALUES(score), param_name = VALUES(param_name), band_label = VALUES(band_label), band_meaning = VALUES(band_meaning)',
                    [$rid, $pid, (int) $raw, $param['name'], $band['label'], $band['meaning']]);
            }
        } elseif ($field === 'attended') {
            if ($raw !== '' && (!preg_match('/^\d{1,3}$/', $raw) || (int) $raw > (int) $class['total_sessions'])) {
                json_err(t('report.err_attended', ['max' => $class['total_sessions']]), 422);
            }
            q('UPDATE reports SET attended_sessions = ? WHERE id = ?', [$raw === '' ? null : (int) $raw, $rid]);
        } elseif ($field === 'certificate') {
            $on = in_array($raw, ['1', 'true'], true) ? 1 : 0;
            q('UPDATE reports SET issue_certificate = ? WHERE id = ?', [$on, $rid]);
            _maybe_number($rid, $class);
        } else {
            abort(400);
        }
        _touch_report($rid);
    });
    json_out(['row' => report_row($class, $sid, $params)]);
}

/** Released report with certificate ticked but no number yet gets one (never reused, PRD 7.4). */
function _maybe_number(int $rid, array $class): void
{
    $r = q_one('SELECT r.status, r.issue_certificate, r.certificate_number, u.name FROM reports r JOIN users u ON u.id = r.student_id WHERE r.id = ?', [$rid]);
    if ($r['status'] === 'released' && $r['issue_certificate'] && !$r['certificate_number']) {
        q('UPDATE reports SET certificate_number = ? WHERE id = ?', [cert_next_number((int) $class['program_id'], $class['program_code'], $r['name']), $rid]);
    }
}

function reports_comment(): void
{
    [$class, $sid] = _report_target();
    $comment = in_str('comment');
    if (len($comment) < COMMENT_MIN || len($comment) > COMMENT_MAX) {
        json_err(t('report.err_comment'), 422);
    }
    tx(function () use ($class, $sid, $comment) {
        $rid = report_id_for((int) $class['id'], $sid);
        q('UPDATE reports SET affective_comment = ?, comment_by = ? WHERE id = ?', [$comment, uid(), $rid]);
        _touch_report($rid);
    });
    json_out(['row' => report_row($class, $sid, class_params((int) $class['program_id'])), 'message' => t('common.saved')]);
}

/** Comment panel summary for one student. */
function reports_summary(): void
{
    $class = require_class(get_int('class_id'));
    $sid = get_int('student_id');
    if (!q_val('SELECT 1 FROM class_students WHERE class_id = ? AND user_id = ?', [$class['id'], $sid])) {
        abort(404);
    }
    json_out(['summary' => student_period_summary($sid, $class)]);
}

/** Release all complete draft reports of a class (PRD 7.6). */
function reports_release(): void
{
    $class = require_class(in_int('class_id') ?? 0);
    $params = class_params((int) $class['program_id']);
    $released = tx(function () use ($class, $params) {
        $n = 0;
        foreach (q('SELECT user_id FROM class_students WHERE class_id = ?', [$class['id']])->fetchAll(PDO::FETCH_COLUMN) as $sid) {
            $row = report_row($class, (int) $sid, $params);
            if ($row['status'] !== 'draft' || !$row['complete']) {
                continue;
            }
            $rid = report_id_for((int) $class['id'], (int) $sid);
            q("UPDATE reports SET status = 'released', released_at = COALESCE(released_at, NOW()), updated_by = ? WHERE id = ?", [uid(), $rid]);
            _maybe_number($rid, $class);
            $n++;
        }
        return $n;
    });
    json_out(['message' => t('report.released_n', ['n' => $released])]);
}

/* ---------- Student side ---------- */

function reports_index(): void
{
    $u = require_role('student');
    $rows = q_all("SELECT r.id, r.released_at, r.edited_after_release_at, r.issue_certificate, r.certificate_number, c.name AS class_name, c.period_start, c.period_end, p.name AS program_name
        FROM reports r JOIN classes c ON c.id = r.class_id JOIN programs p ON p.id = c.program_id
        WHERE r.student_id = ? AND r.status = 'released' ORDER BY r.released_at DESC", [$u['id']]);
    render('reports/index', ['rows' => $rows], t('nav.reports'));
}

/** A released report: its student, or staff of that class. */
function _report_view(int $id): array
{
    $u = require_login();
    $r = report_document($id) ?? abort(404);
    if ($u['role'] === 'student') {
        if ((int) $r['student_id'] !== (int) $u['id'] || $r['status'] !== 'released') {
            abort(404);
        }
    } else {
        require_class((int) $r['class_id']);
    }
    return $r;
}

function reports_show(): void
{
    $r = _report_view(get_int('id'));
    render('reports/show', ['r' => $r, 'bodyClass' => 'print-report'], t('report.title'));
}

function reports_certificate(): void
{
    $r = _report_view(get_int('id'));
    if (!$r['issue_certificate'] || !$r['certificate_number']) {
        abort(404);
    }
    render('reports/certificate', ['r' => $r, 'bodyClass' => 'print-cert', 'scripts' => ['js/cert.js']], t('report.certificate'));
}

/** Bulk print: all released reports, or all issued certificates, of a class (PRD 7.7). */
function reports_print(): void
{
    $class = require_class(get_int('class_id'));
    $kind = ($_GET['kind'] ?? '') === 'certificates' ? 'certificates' : 'reports';
    $cond = $kind === 'certificates' ? " AND r.issue_certificate = 1 AND r.certificate_number IS NOT NULL" : '';
    $ids = q("SELECT r.id FROM reports r JOIN users u ON u.id = r.student_id WHERE r.class_id = ? AND r.status = 'released'$cond ORDER BY u.name", [$class['id']])->fetchAll(PDO::FETCH_COLUMN);
    $docs = array_map(fn($id) => report_document((int) $id), $ids);
    render('reports/print', ['docs' => $docs, 'kind' => $kind, 'class' => $class, 'bodyClass' => $kind === 'certificates' ? 'print-cert' : 'print-report',
        'scripts' => $kind === 'certificates' ? ['js/cert.js'] : []], t($kind === 'certificates' ? 'report.print_certs' : 'report.print_reports'));
}
