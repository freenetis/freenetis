<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

/**
 * Carries only counts and ids, never row content: the legacy database is
 * a production copy with members' personal data, and the report is read,
 * forwarded and stored.
 */
final readonly class Finding
{
    /** @param  list<int|string>  $sample  at most a few ids to look the rows up */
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

    /** @return list<string> the finding's columns; several for a composite key */
    public function columns(): array
    {
        return $this->column === null ? [] : explode(',', $this->column);
    }

    /** A cascade finding comes from other decisions (`Cascades`), not from a check. */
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
