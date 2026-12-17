<?php

declare(strict_types=1);

namespace App\Legacy\Files;

/**
 * What the sync found about the file of one `files` record: how it looked
 * on the legacy disk and under which key it lies in the new store. A
 * missing file has neither size nor key.
 */
final readonly class ManifestEntry
{
    public function __construct(
        public int $id,
        public string $path,
        public ?int $size = null,
        public ?int $modified = null,
        public ?string $sha1 = null,
        public ?string $key = null,
    ) {}

    public static function missing(int $id, string $path): self
    {
        return new self($id, $path);
    }

    public function exists(): bool
    {
        return $this->key !== null;
    }

    /** Without a checksum in the database only the size is verified. */
    public function matches(int $size, ?string $sha1): bool
    {
        return $this->size === $size && ($sha1 === null || $this->sha1 === $sha1);
    }

    /** @param  array<mixed>  $saved */
    public static function fromArray(int $id, array $saved): self
    {
        $int = static fn (string $key): ?int => is_int($saved[$key] ?? null) ? $saved[$key] : null;
        $text = static fn (string $key): ?string => is_string($saved[$key] ?? null) ? $saved[$key] : null;

        return new self($id, $text('path') ?? '', $int('size'), $int('modified'), $text('sha1'), $text('key'));
    }

    /** @return array<string, int|string|null> */
    public function toArray(): array
    {
        return ['path' => $this->path, 'size' => $this->size, 'modified' => $this->modified, 'sha1' => $this->sha1, 'key' => $this->key];
    }
}
