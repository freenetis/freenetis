<?php

declare(strict_types=1);

namespace App\Legacy\Import;

/**
 * One import step, one transaction in the target: a whole table is
 * loaded, a deferred column is filled, or something without a one-to-one
 * target table is converted (permissions, the operator).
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

    /** A column referring to a table loaded after it (itself, or a cycle). */
    public static function fill(string $table, string $column): self
    {
        return new self($table, $column);
    }

    /** The name is the subject of the conversion, not a target table. */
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
