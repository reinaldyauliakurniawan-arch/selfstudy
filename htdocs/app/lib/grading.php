<?php
declare(strict_types=1);

/** Normalize a fill-in answer (PRD 6.3). Same steps for student answers and accepted answers. */
function normalize_answer(string $s): string
{
    if (class_exists('Normalizer')) {
        $s = (string) Normalizer::normalize($s, Normalizer::FORM_C);
    }
    $s = str_replace(['‘', '’', '“', '”'], ["'", "'", '"', '"'], $s);
    $s = (string) preg_replace('/\s+/u', ' ', trim($s));
    $s = mb_strtolower($s, 'UTF-8');
    return rtrim($s, '.,!?;:');
}

/** Exact match after normalization. No fuzzy matching: spelling must be right. */
function grade_fill(?string $answer, array $accepted): bool
{
    if ($answer === null || trim($answer) === '') {
        return false;
    }
    $a = normalize_answer($answer);
    foreach ($accepted as $ok) {
        if ($a === normalize_answer((string) $ok)) {
            return true;
        }
    }
    return false;
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    // Self-check: php -d zend.assertions=1 app/lib/grading.php
    ini_set('assert.exception', '1');
    if ((int) ini_get('zend.assertions') !== 1) {
        fwrite(STDERR, "Run with: php -d zend.assertions=1 app/lib/grading.php\n");
        exit(1);
    }
    foreach (['Went', 'WENT', 'went', 'went.', '  went  ', 'went!'] as $ok) {
        assert(grade_fill($ok, ['went']), "should accept '$ok'");
    }
    foreach (['wnet', 'gone', '', 'wen t'] as $bad) {
        assert(!grade_fill($bad, ['went']), "should reject '$bad'");
    }
    assert(grade_fill('Colour', ['colour', 'color']));
    assert(grade_fill('color', ['colour', 'color']));
    assert(grade_fill('don’t', ["don't"]));
    assert(grade_fill('look   after', ['look after']));
    assert(grade_fill("“yes”", ['"yes"']));
    echo "grading.php self-check passed\n";
}
