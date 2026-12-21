<?php

declare(strict_types=1);

namespace App\Legacy\Files;

use App\Legacy\Import\FirstTenant;
use App\Legacy\Schema\SchemaMap;
use App\Support\Tenancy\Tenancy;
use Closure;
use FilesystemIterator;
use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Copies the legacy installation's files into the new store ahead of the
 * switch-over window, as many times as needed: a file unchanged since the
 * last run (path, size, mtime) is not read again, so the window only
 * levels the difference.
 *
 * The legacy tree and database are never changed and nothing is deleted.
 */
final readonly class FileSync
{
    /** How often the manifest in progress is saved, so an interrupted transfer does not start from zero. */
    private const int SAVE_EVERY = 100;

    public function __construct(
        private SchemaMap $map,
        private FileStore $store,
        private Tenancy $tenancy,
        private FirstTenant $firstTenant,
    ) {}

    public function records(): int
    {
        return in_array('files', $this->map->legacy->tables(), true) ? $this->map->legacy->rowCount('files') : 0;
    }

    /**
     * The files go to the first tenant, the one the import loads the records into, made here when the transfer runs
     * ahead of it.
     *
     * @param  (Closure(): mixed)|null  $advance  called after each record
     */
    public function run(string $source, string $manifestPath, ?Closure $advance = null): SyncSummary
    {
        return $this->tenancy->within(
            $this->firstTenant->ensure(),
            fn (): SyncSummary => $this->transfer($source, $manifestPath, $advance),
        );
    }

    /** @param  (Closure(): mixed)|null  $advance */
    private function transfer(string $source, string $manifestPath, ?Closure $advance): SyncSummary
    {
        $root = realpath($source);

        if ($root === false || ! is_dir($root)) {
            throw new InvalidArgumentException("Adresář se soubory staré instalace {$source} neexistuje.");
        }

        $this->store->sweep();

        $manifest = FileManifest::load($manifestPath);
        $manifest->setSource($root);
        $summary = new SyncSummary;
        $rows = $this->rows();
        $paths = [];

        foreach ($rows as $id => $path) {
            $entry = $this->entry($root, $id, $path, $manifest->entry($id), $summary);
            $manifest->put($entry);
            $paths[$path] = true;
            $summary->records++;
            $summary->bytes += $entry->size ?? 0;

            if ($summary->records % self::SAVE_EVERY === 0) {
                $manifest->save($manifestPath);
            }

            if ($advance instanceof Closure) {
                $advance();
            }
        }

        $manifest->keepOnly(array_keys($rows));
        $this->countUnreferenced($root, $paths, $summary);
        $manifest->setUnreferenced($summary->unreferencedFiles, $summary->unreferencedBytes);
        $manifest->save($manifestPath);

        return $summary;
    }

    /**
     * Compares content with its name, and counts and sizes with the transfer
     * report: the former alone finds a damaged file but not a missing or
     * truncated one.
     */
    public function audit(string $manifestPath): SyncAudit
    {
        $manifest = FileManifest::load($manifestPath);
        $audit = new SyncAudit;

        foreach (array_keys($this->rows()) as $id) {
            $entry = $manifest->entry($id);

            if (! $entry instanceof ManifestEntry || $entry->key === null) {
                continue;
            }

            $audit->records++;
            $audit->bytes += $entry->size ?? 0;
            $stored = $this->store->size($entry->key);

            if ($stored === null) {
                $audit->absent[] = $id;

                continue;
            }

            $audit->stored += $stored;

            if ($stored !== $entry->size) {
                $audit->resized[] = $id;
            } elseif (! $this->store->intact($entry->key)) {
                $audit->damaged[] = $id;
            }
        }

        return $audit;
    }

    /** @return list<int> records whose stored content does not match its name */
    public function damaged(string $manifestPath): array
    {
        return $this->audit($manifestPath)->damaged;
    }

    /** @return array<int, string> id => path in the legacy tree */
    private function rows(): array
    {
        if ($this->records() === 0) {
            return [];
        }

        $rows = [];

        foreach ($this->map->legacy->connection()->select('SELECT `id`, `path` FROM `files` ORDER BY `id`') as $row) {
            if (is_object($row) && is_int($row->id ?? null) && is_string($row->path ?? null)) {
                $rows[$row->id] = $row->path;
            }
        }

        return $rows;
    }

    private function entry(string $root, int $id, string $path, ?ManifestEntry $known, SyncSummary $summary): ManifestEntry
    {
        $file = $this->inside($root, $path);

        if ($file === null) {
            $summary->missing++;

            return ManifestEntry::missing($id, $path);
        }

        $size = (int) filesize($file);
        $modified = (int) filemtime($file);

        if ($known instanceof ManifestEntry && $known->key !== null && [$known->path, $known->size, $known->modified] === [$path, $size, $modified] && $this->store->has($known->key)) {
            $summary->unchanged++;

            return $known;
        }

        $stored = $this->store->store($file);
        $summary->copied++;

        return new ManifestEntry($id, $path, $stored['size'], $modified, $stored['sha1'], $stored['key']);
    }

    /**
     * A path that would lead out of the legacy tree's root (`..` as a
     * directory, a link elsewhere) is not read; it counts as missing.
     */
    private function inside(string $root, string $path): ?string
    {
        $real = realpath($root.DIRECTORY_SEPARATOR.$path);

        return $real !== false && is_file($real) && str_starts_with($real, $root.DIRECTORY_SEPARATOR) ? $real : null;
    }

    /** @param  array<string, true>  $paths */
    private function countUnreferenced(string $root, array $paths, SyncSummary $summary): void
    {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file instanceof SplFileInfo && $file->isFile() && ! isset($paths[substr($file->getPathname(), strlen($root) + 1)])) {
                $summary->unreferencedFiles++;
                $summary->unreferencedBytes += (int) $file->getSize();
            }
        }
    }
}
