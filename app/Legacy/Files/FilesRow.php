<?php

declare(strict_types=1);

namespace App\Legacy\Files;

/**
 * Řádek `files` při importu: `path` se z cesty s uživatelským jménem stává
 * klíčem v novém úložišti a `size` s `hash` popisují obsah, který se opravdu
 * přenesl. Bez obsahu je `path` prázdný — co s takovým záznamem, rozhodl
 * správce (`files.missing`, `files.changed`).
 */
final readonly class FilesRow
{
    public function __construct(private FileManifest $manifest) {}

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function rewrite(array $row): array
    {
        $entry = is_int($row['id'] ?? null) ? $this->manifest->entry($row['id']) : null;

        if (! $entry instanceof ManifestEntry || $entry->key === null || $entry->sha1 === null) {
            return ['path' => null] + $row;
        }

        return ['path' => $entry->key, 'size' => $entry->size, 'hash' => hex2bin($entry->sha1)] + $row;
    }
}
