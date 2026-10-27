<?php

declare(strict_types=1);

namespace App\Legacy\Files;

use RuntimeException;

/**
 * Výsledek synchronizace souborů (F2b.3): pro každý záznam `files` staré
 * databáze, co leželo na disku a pod jakým klíčem je to v novém úložišti.
 * Čte ho preflight (hromádky z 5.15) a import (`files.path`); další
 * synchronizace podle něj přeskočí, co se nezměnilo.
 *
 * Nese původní cesty — ty jsou v databázi staré instalace taky a soubor
 * leží na tomtéž serveru.
 */
final class FileManifest
{
    /** @var array<int, ManifestEntry> */
    private array $entries = [];

    /** Odkud se naposledy přenášelo — průvodce to příště nabídne. */
    private ?string $source = null;

    /** @var array{files: int, bytes: int} soubory na disku, které žádný záznam nezná */
    private array $unreferenced = ['files' => 0, 'bytes' => 0];

    public static function load(string $path): self
    {
        $manifest = new self;
        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($decoded)) {
            return $manifest;
        }

        foreach (is_array($decoded['files'] ?? null) ? $decoded['files'] : [] as $id => $saved) {
            $manifest->entries[(int) $id] = ManifestEntry::fromArray((int) $id, is_array($saved) ? $saved : []);
        }

        $manifest->source = is_string($decoded['source'] ?? null) ? $decoded['source'] : null;
        $unreferenced = is_array($decoded['unreferenced'] ?? null) ? $decoded['unreferenced'] : [];
        $manifest->unreferenced = [
            'files' => is_int($unreferenced['files'] ?? null) ? $unreferenced['files'] : 0,
            'bytes' => is_int($unreferenced['bytes'] ?? null) ? $unreferenced['bytes'] : 0,
        ];

        return $manifest;
    }

    public function entry(int $id): ?ManifestEntry
    {
        return $this->entries[$id] ?? null;
    }

    public function put(ManifestEntry $entry): void
    {
        $this->entries[$entry->id] = $entry;
    }

    /** @param  list<int>  $ids  záznamy, které v databázi ještě jsou */
    public function keepOnly(array $ids): void
    {
        $this->entries = array_intersect_key($this->entries, array_flip($ids));
    }

    public function isEmpty(): bool
    {
        return $this->entries === [];
    }

    public function source(): ?string
    {
        return $this->source;
    }

    public function setSource(string $source): void
    {
        $this->source = $source;
    }

    /** @return array{files: int, bytes: int} */
    public function unreferenced(): array
    {
        return $this->unreferenced;
    }

    public function setUnreferenced(int $files, int $bytes): void
    {
        $this->unreferenced = ['files' => $files, 'bytes' => $bytes];
    }

    /** Zapíše celý soubor naráz — přerušená synchronizace nesmí nechat půlku. */
    public function save(string $path): void
    {
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0o750, true) && ! is_dir($directory)) {
            throw new RuntimeException("Adresář {$directory} nejde založit.");
        }

        $files = [];

        foreach ($this->entries as $id => $entry) {
            $files[(string) $id] = $entry->toArray();
        }

        $temporary = $path.'.tmp';
        file_put_contents($temporary, json_encode(['source' => $this->source, 'files' => $files, 'unreferenced' => $this->unreferenced], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
        rename($temporary, $path);
    }
}
