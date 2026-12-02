<?php
declare(strict_types=1);

/** Extract the Google Drive file id from the three accepted link formats (PRD 6.4). */
function drive_file_id(string $url): ?string
{
    $url = trim($url);
    $id = '[A-Za-z0-9_-]{20,}';
    $patterns = [
        "~^https://drive\.google\.com/file/d/($id)(?:/(?:view|preview)?)?(?:[?#].*)?$~",
        "~^https://drive\.google\.com/open\?(?:.*&)?id=($id)(?:&.*)?$~",
        "~^https://drive\.google\.com/uc\?(?:.*&)?id=($id)(?:&.*)?$~",
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $url, $m)) {
            return $m[1];
        }
    }
    return null;
}

function drive_player(string $fileId, string $title): string
{
    if ($fileId === '') {
        return '<div class="alert alert-info">' . icon('audio') . '<span>' . e(t('passage.audio_missing')) . '</span></div>';
    }
    return '<iframe class="drive-player" src="https://drive.google.com/file/d/' . e($fileId) . '/preview" title="' . e(t('passage.audio_title', ['title' => $title])) . '" allow="autoplay" loading="lazy"></iframe>';
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    ini_set('assert.exception', '1');
    $id = '1AbCdEfGhIjKlMnOpQrStUvWxYz_-123';
    assert(drive_file_id("https://drive.google.com/file/d/$id/view?usp=sharing") === $id);
    assert(drive_file_id("https://drive.google.com/open?id=$id") === $id);
    assert(drive_file_id("https://drive.google.com/uc?id=$id&export=download") === $id);
    assert(drive_file_id('https://example.com/file/d/' . $id) === null);
    assert(drive_file_id('https://drive.google.com/file/d/short/view') === null);
    echo "drive.php self-check passed\n";
}
