<?php

declare(strict_types=1);

namespace App\Legacy;

use App\Legacy\Preflight\Finding;

/**
 * Rozhodnutí správce o jednom blokujícím nálezu — co s postiženými řádky
 * udělá převod. Patří k nálezu přes kód a místo (tabulka, sloupec), ne přes
 * řádky: příští běh preflightu ho najde, i když se počet řádků mezitím
 * změnil.
 */
final readonly class Decision
{
    public function __construct(
        public string $code,
        public ?string $table,
        public ?string $column,
        public string $action,
        public ?string $value = null,
        public ?string $note = null,
    ) {}

    public static function about(Finding $finding, string $action, ?string $value = null): self
    {
        return new self($finding->code, $finding->table, $finding->column, $action, $value);
    }

    public function concerns(Finding $finding): bool
    {
        return $this->code === $finding->code && $this->table === $finding->table && $this->column === $finding->column;
    }

    public function samePlaceAs(self $other): bool
    {
        return $this->code === $other->code && $this->table === $other->table && $this->column === $other->column;
    }

    /** @return array<string, string|null> */
    public function toArray(): array
    {
        return array_filter([
            'code' => $this->code,
            'table' => $this->table,
            'column' => $this->column,
            'action' => $this->action,
            'value' => $this->value,
            'note' => $this->note,
        ], static fn (?string $value): bool => $value !== null);
    }
}
