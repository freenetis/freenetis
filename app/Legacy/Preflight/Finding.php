<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

/**
 * Jeden nález preflightu.
 *
 * **Nese jen počty a identifikátory, nikdy obsah řádků.** Stará databáze
 * je kopie produkce s osobními údaji členů a report se čte, přeposílá
 * a ukládá.
 */
final readonly class Finding
{
    /** @param  list<int|string>  $sample  nejvýš pár identifikátorů pro dohledání */
    public function __construct(
        public string $code,
        public Severity $severity,
        public string $message,
        public ?string $table = null,
        public ?string $column = null,
        public int $count = 0,
        public array $sample = [],
        public ?string $resolution = null,
        public ?Rows $rows = null,
    ) {}

    public function place(): string
    {
        return trim(($this->table ?? '').($this->column !== null ? '.'.$this->column : ''), '.');
    }

    public function resolvedBy(string $action): self
    {
        return new self($this->code, $this->severity, $this->message, $this->table, $this->column, $this->count, $this->sample, $action, $this->rows);
    }

    /** @return list<string> sloupce nálezu — u složeného klíče víc */
    public function columns(): array
    {
        return $this->column === null ? [] : explode(',', $this->column);
    }

    /** Nález kaskády — nepochází z kontroly, ale z jiných rozhodnutí (`Cascades`). */
    public function isCascade(): bool
    {
        return str_starts_with($this->code, 'reference.cascade');
    }

    public function isOpenBlocker(): bool
    {
        return $this->severity === Severity::Blocker && $this->resolution === null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'severity' => $this->severity->value,
            'table' => $this->table,
            'column' => $this->column,
            'count' => $this->count,
            'sample' => $this->sample,
            'message' => $this->message,
            'resolution' => $this->resolution,
        ];
    }
}
