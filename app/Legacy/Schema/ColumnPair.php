<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/** The same column in the legacy database and in the target schema. */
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
