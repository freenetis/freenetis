<?php

declare(strict_types=1);

namespace App\Legacy\Files;

/**
 * What the store says about the transferred files against the manifest.
 * Counts, sizes and ids only, never content.
 */
final class SyncAudit
{
    /** @var list<int> records whose key holds nothing in the store */
    public array $absent = [];

    /** @var list<int> records whose content has a different size than was transferred */
    public array $resized = [];

    /** @var list<int> records whose content does not match its name */
    public array $damaged = [];

    public int $records = 0;

    public int $bytes = 0;

    public int $stored = 0;

    public function fits(): bool
    {
        return $this->absent === [] && $this->resized === [] && $this->damaged === [] && $this->bytes === $this->stored;
    }

    /** @return list<list<string>> */
    public function rows(): array
    {
        $number = static fn (int $value): string => number_format($value, 0, ',', ' ');

        return [
            ['záznamů s obsahem', $number($this->records)],
            ['velikost podle manifestu', sprintf('%.1f GB', $this->bytes / 1_000_000_000)],
            ['velikost v úložišti', sprintf('%.1f GB', $this->stored / 1_000_000_000)],
            ['pod klíčem nic neleží', $number(count($this->absent))],
            ['jiná velikost', $number(count($this->resized))],
            ['obsah neodpovídá jménu', $number(count($this->damaged))],
        ];
    }
}
