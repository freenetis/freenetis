<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/** Sloupec staré databáze, jak ho popisuje `information_schema` MySQL. */
final readonly class LegacyColumn
{
    /**
     * @param  string  $dataType  `varchar`, `int`, `datetime`, …
     * @param  string  $columnType  celý typ včetně délky, např. `tinyint(1)`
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
