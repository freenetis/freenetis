<?php

declare(strict_types=1);

namespace App\Legacy\Import;

/**
 * Jeden krok importu — jedna transakce v cíli. Buď se nahraje celá tabulka,
 * nebo se doplní odložený sloupec. Přerušený import pokračuje prvním
 * krokem, který nedoběhl.
 */
final readonly class Step
{
    private function __construct(
        public string $table,
        public ?string $column = null,
    ) {}

    public static function table(string $table): self
    {
        return new self($table);
    }

    /** Sloupec, který odkazuje na tabulku nahranou až po něm (sám na sebe, cyklus). */
    public static function fill(string $table, string $column): self
    {
        return new self($table, $column);
    }

    public function isFill(): bool
    {
        return $this->column !== null;
    }

    public function key(): string
    {
        return $this->column === null ? $this->table : "{$this->table}.{$this->column}";
    }
}
