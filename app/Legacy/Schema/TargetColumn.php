<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/** Sloupec cílového schématu — tak, jak ho postavily migrace (5.8). */
final readonly class TargetColumn
{
    /**
     * @param  string  $typeName  jméno typu v Postgresu: `int8`, `bool`, `inet`, `numeric`, …
     * @param  string  $type  celý typ, např. `numeric(14,2)` nebo `character varying(254)`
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

    /** Počet číslic, které `numeric` unese; u ostatních typů null. */
    public function precision(): ?int
    {
        return preg_match('/^numeric\((\d+),\d+\)$/', $this->type, $match) === 1 ? (int) $match[1] : null;
    }

    /** Nejvyšší hodnota celočíselného typu; u ostatních null. */
    public function integerMaximum(): ?int
    {
        return match ($this->typeName) {
            'int2' => 32767,
            'int4' => 2147483647,
            default => null,
        };
    }
}
