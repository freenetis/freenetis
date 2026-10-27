<?php

declare(strict_types=1);

namespace App\Legacy\Files;

/** Co synchronizace souborů udělala — jen počty a velikosti. */
final class SyncSummary
{
    public int $records = 0;

    public int $copied = 0;

    public int $unchanged = 0;

    public int $missing = 0;

    public int $bytes = 0;

    public int $unreferencedFiles = 0;

    public int $unreferencedBytes = 0;

    /** @return list<list<string>> */
    public function rows(): array
    {
        $number = static fn (int $value): string => number_format($value, 0, ',', ' ');

        return [
            ['záznamů v databázi', $number($this->records)],
            ['zkopírováno teď', $number($this->copied)],
            ['beze změny od minula', $number($this->unchanged)],
            ['chybí na disku', $number($this->missing)],
            ['velikost přenesených', sprintf('%.1f GB', $this->bytes / 1_000_000_000)],
            ['na disku, ale bez záznamu (nepřenáší se)', $number($this->unreferencedFiles).sprintf(' (%.1f GB)', $this->unreferencedBytes / 1_000_000_000)],
        ];
    }
}
