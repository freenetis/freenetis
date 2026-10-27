<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Files\FileManifest;
use App\Legacy\Files\ManifestEntry;
use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Support\Facades\Config;

/**
 * Smíření databáze s diskem (5.15, F2b.3 krok 1) podle manifestu, který
 * vyrobila synchronizace souborů. Hromádky:
 *
 * - **chybí na disku** a **jiný obsah, než říká DB** — převod je potichu
 *   nepřenese ani nezahodí, rozhodne správce;
 * - **leží na disku, není v DB** — jen počet a velikost, nic se nemaže.
 *
 * Záznam, který synchronizace ještě neviděla, zastaví převod: import by
 * nevěděl, kde jeho obsah leží.
 */
final class FileSyncCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        if (! in_array('files', $map->convertedTables(), true)) {
            return;
        }

        $manifest = FileManifest::load(Config::string('freenetis.legacy_files_manifest'));
        $piles = ['files.not_synced' => [], 'files.missing' => [], 'files.changed' => []];

        foreach ($map->legacy->connection()->select('SELECT `id`, `path`, `size`, LOWER(HEX(`hash`)) AS sha1 FROM `files` ORDER BY `id`') as $row) {
            if (is_object($row) && is_int($row->id ?? null)) {
                $pile = $this->pile($manifest->entry($row->id), $row);

                if ($pile !== null) {
                    $piles[$pile][] = $row->id;
                }
            }
        }

        yield from $this->findingsFor($piles);

        $unreferenced = $manifest->unreferenced();

        if ($unreferenced['files'] > 0) {
            yield new Finding('files.unreferenced', Severity::Info, sprintf('Soubory na disku, které žádný záznam nezná (%.1f GB) — nepřenášejí se, nic se nemaže.', $unreferenced['bytes'] / 1_000_000_000), 'files', count: $unreferenced['files']);
        }
    }

    private function pile(?ManifestEntry $entry, object $row): ?string
    {
        $path = is_string($row->path ?? null) ? $row->path : '';
        $size = is_numeric($row->size ?? null) ? (int) $row->size : -1;
        $sha1 = is_string($row->sha1 ?? null) && trim($row->sha1, '0') !== '' ? $row->sha1 : null;

        return match (true) {
            ! $entry instanceof ManifestEntry || $entry->path !== $path => 'files.not_synced',
            ! $entry->exists() => 'files.missing',
            ! $entry->matches($size, $sha1) => 'files.changed',
            default => null,
        };
    }

    /**
     * @param  array<string, list<int>>  $piles
     * @return iterable<Finding>
     */
    private function findingsFor(array $piles): iterable
    {
        $messages = [
            'files.not_synced' => 'Soubor záznamu ještě nebyl přenesen, nebo se záznam od přenosu změnil — spusť přenos souborů (`freenetis:legacy:files`) znovu.',
            'files.missing' => 'Soubor záznamu na disku staré instalace chybí.',
            'files.changed' => 'Soubor na disku má jinou velikost nebo kontrolní součet, než říká databáze.',
        ];

        foreach ($piles as $code => $ids) {
            if ($ids !== []) {
                $rows = new Rows('`id` IN ('.implode(', ', $ids).')');
                yield new Finding($code, Severity::Blocker, $messages[$code], 'files', 'path', count($ids), array_slice($ids, 0, Sample::SIZE), rows: $rows);
            }
        }
    }
}
