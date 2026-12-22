<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/** A legacy column and the column of the target it goes to; `table` and `name()` are the legacy ones. */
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
