<?php

declare(strict_types=1);

namespace App\Legacy\Import;

/**
 * Jeden krok importu — jedna transakce v cíli. Buď se nahraje celá tabulka,
 * nebo se doplní odložený sloupec, nebo se převede něco, co v cíli tabulku
 * jedna ku jedné nemá (oprávnění, F2b.4). Přerušený import pokračuje prvním
 * krokem, který nedoběhl.
 */
final readonly class Step
{
    private function __construct(
        public string $table,
        public ?string $column = null,
        public bool $semantic = false,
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

    /** Sémantický převod — jméno je předmět převodu, ne tabulka v cíli. */
    public static function semantic(string $subject): self
    {
        return new self($subject, null, true);
    }

    public function isFill(): bool
    {
        return $this->column !== null;
    }

    public function key(): string
    {
        return match (true) {
            $this->semantic => '@'.$this->table,
            $this->column === null => $this->table,
            default => "{$this->table}.{$this->column}",
        };
    }
}
