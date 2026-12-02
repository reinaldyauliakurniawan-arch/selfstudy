<?php
declare(strict_types=1);

/** Standard question count per TOEFL ITP section (PRD 6.6). */
const TOEFL_STANDARD = ['listening' => 50, 'structure' => 40, 'reading' => 50];
const TOEFL_DEFAULT_MIN = ['listening' => 35, 'structure' => 25, 'reading' => 55];
const TOEFL_TITLES = ['listening' => 'Listening Comprehension', 'structure' => 'Structure & Written Expression', 'reading' => 'Reading Comprehension'];

/** Normal mode: round(points correct / points total × 100), 0–100. */
function score_normal(int $pointsCorrect, int $pointsTotal): int
{
    return $pointsTotal > 0 ? (int) round($pointsCorrect / $pointsTotal * 100) : 0;
}

/** Raw score scaled to the standard count when the section has a non-standard number of questions. */
function toefl_raw_eq(string $type, int $raw, int $n): int
{
    $N = TOEFL_STANDARD[$type];
    if ($n <= 0) {
        return 0;
    }
    return $n === $N ? $raw : (int) round($raw / $n * $N);
}

/** @param array $table [type => [raw => scaled]] */
function toefl_scaled(string $type, int $rawEq, array $table): int
{
    $rawEq = max(0, min($rawEq, TOEFL_STANDARD[$type]));
    return (int) ($table[$type][$rawEq] ?? 31);
}

function toefl_total(int $l, int $s, int $r): int
{
    return (int) round(($l + $s + $r) * 10 / 3);
}

function toefl_table(): array
{
    $t = [];
    foreach (q_all('SELECT section_type, raw, scaled FROM toefl_conversion') as $r) {
        $t[$r['section_type']][(int) $r['raw']] = (int) $r['scaled'];
    }
    return $t;
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    // Self-check: php -d zend.assertions=1 app/lib/scoring.php  (uses the default table from schema.sql)
    ini_set('assert.exception', '1');
    $table = [];
    $csv = <<<CSV
    0,31,31,31
    20,44,47,45
    25,48,51,49
    38,55,66,56
    40,56,68,57
    50,68,,67
    CSV;
    foreach (explode("\n", $csv) as $line) {
        [$raw, $l, $s, $r] = array_map('trim', explode(',', $line));
        $table['listening'][(int) $raw] = (int) $l;
        if ($s !== '') {
            $table['structure'][(int) $raw] = (int) $s;
        }
        $table['reading'][(int) $raw] = (int) $r;
    }
    // Normal
    assert(score_normal(7, 9) === 78);
    assert(score_normal(0, 10) === 0);
    assert(score_normal(10, 10) === 100);
    assert(score_normal(0, 0) === 0);
    // Case 1: full-length, perfect score → 677
    assert(toefl_total(toefl_scaled('listening', toefl_raw_eq('listening', 50, 50), $table), toefl_scaled('structure', toefl_raw_eq('structure', 40, 40), $table), toefl_scaled('reading', toefl_raw_eq('reading', 50, 50), $table)) === 677);
    // Case 2: all zero → 310
    assert(toefl_total(31, 31, 31) === 310);
    // Case 3: non-standard count: 10 listening questions, 4 right → raw_eq round(4/10*50)=20 → 44
    assert(toefl_raw_eq('listening', 4, 10) === 20);
    assert(toefl_scaled('listening', 20, $table) === 44);
    // 8 structure questions, 5 right → round(5/8*40)=25 → 51 ; 20 reading, 10 right → 25 → 49
    assert(toefl_raw_eq('structure', 5, 8) === 25);
    assert(toefl_raw_eq('reading', 10, 20) === 25);
    assert(toefl_total(44, 51, 49) === 480);
    // Example from 6.8: L 55 / S 66 / R 56 → round(177*10/3) = 590
    assert(toefl_total(55, 66, 56) === 590);
    echo "scoring.php self-check passed\n";
}
