<?php

declare(strict_types=1);

namespace App\Http\Resources\Table;

/**
 * One field of a listing: what it is called, and what may be done with it.
 *
 * The same declaration is read twice — once to build the allow-list the
 * query is held to, and once to tell the page which columns it may offer.
 * One declaration, so the two cannot drift apart.
 *
 * A field that is not a column of the table — a translated name, a prefix
 * that comes from another table, a relation the resource folds into a row —
 * is declared all the same: the page's column menu is built from this list,
 * and a field missing from it is a column the reader can never show. What
 * such a field cannot be is sorted or searched, because there is nothing
 * for the database to sort or search by.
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
