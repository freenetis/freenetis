<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/** Týž sloupec ve staré databázi a v cílovém schématu. */
final readonly class ColumnPair
{
    public function __construct(
        public string $table,
        public LegacyColumn $legacy,
        public TargetColumn $target,
    ) {}

    public function name(): string
    {
        return $this->legacy->name;
    }
}
