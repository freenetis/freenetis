<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/** A legacy column as MySQL's `information_schema` describes it. */
final readonly class LegacyColumn
{
    /**
     * @param  string  $dataType  `varchar`, `int`, `datetime`, …
     * @param  string  $columnType  the full type with its length, e.g. `tinyint(1)`
     */
    public function __construct(
        public string $name,
        public string $dataType,
        public string $columnType,
        public bool $nullable,
        public ?int $maxLength,
    ) {}

    public function isDateLike(): bool
    {
        return in_array($this->dataType, ['date', 'datetime', 'timestamp'], true);
    }

    public function isText(): bool
    {
        return in_array($this->dataType, ['char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext'], true);
    }
}
