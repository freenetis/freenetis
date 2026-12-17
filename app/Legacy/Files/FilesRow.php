<?php

declare(strict_types=1);

namespace App\Legacy\Files;

/**
 * A `files` row on import: `path` turns from a path with a user-given name
 * into a key in the new store, and `size` with `hash` describe the content
 * really transferred. Without content `path` is empty; what happens to
 * such a record was decided by the admin (`files.missing`, `files.changed`).
 */
final readonly class FilesRow
{
    public function __construct(private FileManifest $manifest) {}

    /**
     * @param  array<string, mixed>  $row
     * @param  bool  $withoutContent  decision `keep-record`: the record stays, the content does not
     * @return array<string, mixed>
     */
    public function rewrite(array $row, bool $withoutContent = false): array
    {
        // Size and hash then stay as in the legacy database: they describe the
        // content the record speaks of, not the one knowingly left behind.
        if ($withoutContent) {
            return ['path' => null] + $row;
        }

        $entry = is_int($row['id'] ?? null) ? $this->manifest->entry($row['id']) : null;

        if (! $entry instanceof ManifestEntry || $entry->key === null || $entry->sha1 === null) {
            return ['path' => null] + $row;
        }

        return ['path' => $entry->key, 'size' => $entry->size, 'hash' => hex2bin($entry->sha1)] + $row;
    }
}
