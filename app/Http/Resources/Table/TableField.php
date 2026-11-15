<?php

declare(strict_types=1);

namespace App\Http\Resources\Table;

/**
 * One field of a listing: what it is called, and what may be done with it.
 *
 * The same declaration is read twice — once to build the allow-list the
 * query is held to, and once to tell the page which columns it may offer
 * for sorting, searching and hiding. One declaration, so the two cannot
 * drift apart.
 */
final readonly class TableField
{
    public function __construct(
        public string $name,
        public bool $sortable = false,
        public bool $searchable = false,
    ) {}

    public static function make(string $name): self
    {
        return new self($name);
    }

    public function sortable(): self
    {
        return new self($this->name, true, $this->searchable);
    }

    public function searchable(): self
    {
        return new self($this->name, $this->sortable, true);
    }
}
