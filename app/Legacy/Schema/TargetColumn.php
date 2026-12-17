<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/** A column of the target schema as the migrations built it. */
final readonly class TargetColumn
{
    /**
     * @param  string  $typeName  the Postgres type name: `int8`, `bool`, `inet`, `numeric`, …
     * @param  string  $type  the full type, e.g. `numeric(14,2)` or `character varying(254)`
     */
    public function __construct(
        public string $name,
        public string $typeName,
        public string $type,
        public bool $nullable,
        public bool $hasDefault,
    ) {}

    public function length(): ?int
    {
        return preg_match('/^character varying\((\d+)\)$/', $this->type, $match) === 1 ? (int) $match[1] : null;
    }

    public function scale(): ?int
    {
        return preg_match('/^numeric\(\d+,(\d+)\)$/', $this->type, $match) === 1 ? (int) $match[1] : null;
    }

    /** The number of digits a `numeric` holds; null for other types. */
    public function precision(): ?int
    {
        return preg_match('/^numeric\((\d+),\d+\)$/', $this->type, $match) === 1 ? (int) $match[1] : null;
    }

    /** The highest value of an integer type; null for other types. */
    public function integerMaximum(): ?int
    {
        return match ($this->typeName) {
            'int2' => 32767,
            'int4' => 2147483647,
            default => null,
        };
    }
}
