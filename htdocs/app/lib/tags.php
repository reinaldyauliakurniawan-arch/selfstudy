<?php
declare(strict_types=1);

function tag_clean(string $name): string
{
    return (string) preg_replace('/\s+/u', ' ', trim($name));
}

/**
 * Resolve tag names to ids. Matching is case-insensitive via the _ci collation (PRD 6.1).
 * With $create, unknown names become new tags; otherwise they are skipped.
 */
function tag_ids_for_names(array $names, bool $create = false): array
{
    $ids = [];
    foreach ($names as $n) {
        $n = tag_clean((string) $n);
        if ($n === '' || len($n) > 60) {
            continue;
        }
        $id = q_val('SELECT id FROM skill_tags WHERE name = ?', [$n]);
        if (!$id && $create) {
            q('INSERT INTO skill_tags (name) VALUES (?)', [$n]);
            $id = db()->lastInsertId();
        }
        if ($id) {
            $ids[(int) $id] = (int) $id;
        }
    }
    return array_values($ids);
}
