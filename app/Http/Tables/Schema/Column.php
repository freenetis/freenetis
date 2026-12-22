<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\QueryBuilder\AllowedSort;

final class Column
{
    private bool $sortable = false;

    private ?string $sortBy = null;

    /** @var (Closure(Builder<Model>, 'asc'|'desc'): mixed)|null */
    private ?Closure $sortVia = null;

    private bool $searchable = false;

    private ?string $searchIn = null;

    private bool $visible = true;

    private bool $hideable = false;

    private bool $declared = true;

    /** @var list<array{value: int|string, label: string, tone?: string}>|null */
    private ?array $options = null;

    /** @var array{resource: string, key: string}|null */
    private ?array $link = null;

    private function __construct(
        public readonly string $name,
        private string $type,
    ) {}

    public static function text(string $name): self
    {
        return new self($name, 'text');
    }

    public static function number(string $name): self
    {
        return new self($name, 'number');
    }

    public static function money(string $name): self
    {
        return new self($name, 'money');
    }

    public static function date(string $name): self
    {
        return new self($name, 'date');
    }

    public static function datetime(string $name): self
    {
        return new self($name, 'datetime');
    }

    public static function boolean(string $name): self
    {
        return new self($name, 'boolean');
    }

    public static function badge(string $name): self
    {
        return new self($name, 'badge');
    }

    public static function link(string $name): self
    {
        return new self($name, 'link');
    }

    /** The tenant of a row by its slug, drawn from the tenants of the session (`TenantColumn`). */
    public static function organization(string $name): self
    {
        return new self($name, 'organization');
    }

    /** @param  string|null  $by  the database column to sort by when the cell shows a computed or translated value */
    public function sortable(?string $by = null): self
    {
        $this->sortable = true;
        $this->sortBy = $by;

        return $this;
    }

    /** @param  Closure(Builder<Model>, 'asc'|'desc'): mixed  $via  orders the query, given the direction (`asc`, `desc`) */
    public function sortableVia(Closure $via): self
    {
        $this->sortable = true;
        $this->sortVia = $via;

        return $this;
    }

    /** @param  string|null  $in  the database column to search when it is not the column's own name */
    public function searchable(?string $in = null): self
    {
        $this->searchable = true;
        $this->searchIn = $in;

        return $this;
    }

    /** A column the reader may hide; one without it is always shown. */
    public function hideable(): self
    {
        $this->hideable = true;

        return $this;
    }

    /** A column the reader may add, and so hide again. */
    public function hiddenByDefault(): self
    {
        $this->visible = false;
        $this->hideable = true;

        return $this;
    }

    public function isHideable(): bool
    {
        return $this->hideable;
    }

    /** Declares the column only for a reader the condition holds for. */
    public function when(bool $condition): self
    {
        $this->declared = $condition;

        return $this;
    }

    /** @param  class-string|array<int|string, string>  $source */
    public function options(string|array $source): self
    {
        $this->options = Options::from($source);

        return $this;
    }

    /** A reader who may not read the target gets plain text, so the table passes the target Policy's answer. */
    public function to(string $resource, string $key = 'id', bool $allowed = true): self
    {
        if ($allowed) {
            $this->link = ['resource' => $resource, 'key' => $key];
        } else {
            $this->type = 'text';
        }

        return $this;
    }

    public function isDeclared(): bool
    {
        return $this->declared;
    }

    public function sort(bool $descending = false): ?AllowedSort
    {
        $via = $this->sortVia;
        if ($via instanceof Closure) {
            return AllowedSort::callback(
                ($descending ? '-' : '').$this->name,
                static fn (Builder $query, bool $down): mixed => $via($query, $down ? 'desc' : 'asc'),
            );
        }

        return $this->sortable
            ? AllowedSort::field(($descending ? '-' : '').$this->name, $this->sortBy ?? $this->name)
            : null;
    }

    public function searchColumn(): ?string
    {
        return $this->searchable ? ($this->searchIn ?? $this->name) : null;
    }

    /** @return array<string, mixed> */
    public function toMeta(string $label): array
    {
        return array_filter([
            'name' => $this->name,
            'label' => $label,
            'type' => $this->type,
            'sortable' => $this->sortable,
            'searchable' => $this->searchable,
            'visible' => $this->visible,
            'hideable' => $this->hideable,
            'options' => $this->options,
            'link' => $this->link,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
