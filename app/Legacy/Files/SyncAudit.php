<?php

declare(strict_types=1);

namespace App\Legacy\Files;

/**
 * Co o přenesených souborech říká úložiště proti tomu, co o nich říká
 * manifest. Jen počty, velikosti a identifikátory — obsah ne (5.8).
 */
final class SyncAudit
{
    /** @var list<int> záznamy, pod jejichž klíčem v úložišti nic neleží */
    public array $absent = [];

    /** @var list<int> záznamy, jejichž obsah má jinou velikost, než se přenesla */
    public array $resized = [];

    /** @var list<int> záznamy, jejichž obsah neodpovídá svému jménu */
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
