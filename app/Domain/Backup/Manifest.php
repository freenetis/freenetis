<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use App\Support\StringKeys;

/**
 * Co archiv o sobě říká.
 *
 * Bez manifestu je archiv hromada bajtů, o které se při obnově jen
 * doufá. Nese verzi schématu (podle ní obnova archiv přijme, nebo
 * odmítne), kontrolní součty a kdy vznikl.
 *
 * **`.env` v archivu není** — nese tajemství a patří do správy serveru.
 */
final readonly class Manifest
{
    public const int FORMAT = 1;

    public const string NAME = 'manifest.json';

    /**
     * @param  string  $schemaVersion  poslední provedená migrace
     * @param  array<string, array{sha256: string, bytes: int}>  $files
     */
    public function __construct(
        public string $createdAt,
        public string $schemaVersion,
        public int $migrations,
        public string $databaseSha256,
        public int $databaseBytes,
        public array $files = [],
        public ?string $appVersion = null,
    ) {}

    public function fileBytes(): int
    {
        return array_sum(array_column($this->files, 'bytes'));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'format' => self::FORMAT,
            'created_at' => $this->createdAt,
            // Verzi aplikace doplní F2.7, až `/version` vznikne.
            'app_version' => $this->appVersion,
            'schema' => ['last_migration' => $this->schemaVersion, 'migrations' => $this->migrations],
            'database' => ['sha256' => $this->databaseSha256, 'bytes' => $this->databaseBytes],
            'files' => [
                'count' => count($this->files),
                'bytes' => $this->fileBytes(),
                'entries' => $this->files,
            ],
        ];
    }

    /** @param array<string, mixed> $stored */
    public static function fromArray(array $stored): self
    {
        if (($stored['format'] ?? null) !== self::FORMAT) {
            throw new UnreadableArchive('Archiv je v neznámém formátu.');
        }

        $schema = self::mapAt($stored, 'schema');
        $database = self::mapAt($stored, 'database');

        return new self(
            self::text($stored, 'created_at'),
            self::text($schema, 'last_migration'),
            self::number($schema, 'migrations'),
            self::text($database, 'sha256'),
            self::number($database, 'bytes'),
            self::entries(self::mapAt($stored, 'files')),
            is_string($stored['app_version'] ?? null) ? $stored['app_version'] : null,
        );
    }

    /**
     * Soubory tak, jak je manifest popisuje.
     *
     * Co se číst nedá, se do seznamu nedostane — ověření po obnově pak
     * ohlásí chybějící soubor, místo aby se spolehlo na poškozený zápis.
     *
     * @param  array<string, mixed>  $files
     * @return array<string, array{sha256: string, bytes: int}>
     */
    private static function entries(array $files): array
    {
        $entries = [];

        foreach (self::mapAt($files, 'entries') as $path => $entry) {
            $described = is_array($entry) ? StringKeys::of($entry) : [];

            if (is_string($described['sha256'] ?? null)) {
                $entries[$path] = [
                    'sha256' => $described['sha256'],
                    'bytes' => self::number($described, 'bytes'),
                ];
            }
        }

        return $entries;
    }

    /**
     * @param  array<string, mixed>  $source
     * @return array<string, mixed>
     */
    private static function mapAt(array $source, string $key): array
    {
        $value = $source[$key] ?? null;
        $map = [];

        foreach (is_array($value) ? $value : [] as $name => $item) {
            $map[(string) $name] = $item;
        }

        return $map;
    }

    /** @param array<string, mixed> $source */
    private static function text(array $source, string $key): string
    {
        $value = $source[$key] ?? null;

        return is_scalar($value) ? (string) $value : '';
    }

    /** @param array<string, mixed> $source */
    private static function number(array $source, string $key): int
    {
        $value = $source[$key] ?? null;

        return is_numeric($value) ? (int) $value : 0;
    }
}
