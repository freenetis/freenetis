<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Carbon;
use Spatie\QueryBuilder\AllowedFilter;
use Throwable;

/** The type of a filter says how it searches; the reader picks no operator. */
final class Filter
{
    private ?string $column = null;

    private bool $exact = false;

    private bool $negatable = false;

    private bool $textual = false;

    private mixed $default = null;

    private bool $declared = true;

    /** @var list<array{value: int|string, label: string, tone?: string}>|null */
    private ?array $options = null;

    private function __construct(
        public readonly string $name,
        private readonly string $type,
    ) {}

    public static function text(string $name): self
    {
        return new self($name, 'text');
    }

    public static function select(string $name): self
    {
        return new self($name, 'select');
    }

    public static function boolean(string $name): self
    {
        return new self($name, 'boolean');
    }

    public static function number(string $name): self
    {
        return new self($name, 'number');
    }

    public static function date(string $name): self
    {
        return new self($name, 'date');
    }

    public static function network(string $name): self
    {
        return new self($name, 'network');
    }

    public static function empty(string $name): self
    {
        return new self($name, 'empty');
    }

    /** The database column, when it is not the filter's own name. */
    public function column(string $column): self
    {
        $this->column = $column;

        return $this;
    }

    /** A text filter that matches the whole value instead of a part of it. */
    public function exact(): self
    {
        $this->exact = true;

        return $this;
    }

    /** A select without options takes whole numbers unless its column holds text. */
    public function ofText(): self
    {
        $this->textual = true;

        return $this;
    }

    /** Offers the negation as `filter[{name}_not]`. */
    public function negatable(): self
    {
        $this->negatable = true;

        return $this;
    }

    /** The value that holds until the address names the filter; a range takes `['from' => …, 'to' => …]`. */
    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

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

    public function isDeclared(): bool
    {
        return $this->declared;
    }

    /** @return list<AllowedFilter> */
    public function allowed(): array
    {
        return match ($this->type) {
            'number', 'date' => $this->range(),
            'empty' => [$this->callback(
                $this->name.'_empty',
                fn (Builder $query, mixed $value): Builder => $this->isEmpty($query, $this->truthy($value)),
            )],
            default => $this->single(),
        };
    }

    /** @return array<string, mixed> */
    public function toMeta(string $label): array
    {
        return array_filter([
            'name' => $this->name,
            'label' => $label,
            'type' => $this->type,
            'options' => $this->options,
            'negatable' => $this->negatable ?: null,
            'match' => $this->exact ? 'exact' : null,
            'default' => $this->default,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /** @return list<AllowedFilter> */
    private function single(): array
    {
        $filter = $this->callback(
            $this->name,
            fn (Builder $query, mixed $value): Builder => $this->apply($query, $value, false),
        );

        if ($this->default !== null) {
            $filter->default($this->default);
        }

        if (! $this->negatable) {
            return [$filter];
        }

        return [$filter, $this->callback(
            $this->name.'_not',
            fn (Builder $query, mixed $value): Builder => $this->apply($query, $value, true),
        )];
    }

    /** @return list<AllowedFilter> */
    private function range(): array
    {
        $bounds = [];

        foreach (['from' => '>=', 'to' => '<='] as $side => $operator) {
            $bound = $this->callback(
                $this->name.'_'.$side,
                fn (Builder $query, mixed $value): Builder => $this->bound($query, $operator, $value),
            );

            if (is_array($this->default) && isset($this->default[$side])) {
                $bound->default($this->default[$side]);
            }

            $bounds[] = $bound;
        }

        return $bounds;
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private function apply(Builder $query, mixed $value, bool $negated): Builder
    {
        $column = $this->qualified($query);

        return match ($this->type) {
            'select' => $this->oneOf($query, $column, $this->values($value), $negated),
            'boolean' => $query->where($column, $this->truthy($value)),
            'network' => $negated
                ? $query->where(fn (Builder $not): Builder => $not
                    ->whereNot($column, '<<=', $this->networkOf($value))
                    ->orWhereNull($column))
                : $query->where($column, '<<=', $this->networkOf($value)),
            default => $this->matchText($query, $column, $this->scalar($value), $negated),
        };
    }

    /**
     * @param  Builder<Model>  $query
     * @param  list<string>  $values
     * @return Builder<Model>
     */
    private function oneOf(Builder $query, string $column, array $values, bool $negated): Builder
    {
        if ($this->options === null && ! $this->textual) {
            // Written into the query as numbers: a bound one wider than the column is refused by the database.
            $numbers = array_map(intval(...), $values);

            return $negated
                ? $query->where(static fn (Builder $not): Builder => $not
                    ->whereNot(static fn (Builder $in): Builder => $in->whereIntegerInRaw($column, $numbers))
                    ->orWhereNull($column))
                : $query->whereIntegerInRaw($column, $numbers);
        }

        return $negated
            ? $query->where(static fn (Builder $not): Builder => $not->whereNotIn($column, $values)->orWhereNull($column))
            : $query->whereIn($column, $values);
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private function matchText(Builder $query, string $column, string $value, bool $negated): Builder
    {
        if ($value === '') {
            return $query;
        }

        $operator = $this->exact ? '=' : 'ilike';
        $needle = $this->exact ? $value : '%'.addcslashes($value, '%_\\').'%';

        if (! $negated) {
            return $query->where($column, $operator, $needle);
        }

        return $query->where(fn (Builder $not): Builder => $not
            ->whereNot($column, $operator, $needle)
            ->orWhereNull($column));
    }

    /**
     * @param  Builder<Model>  $query
     * @param  '<='|'>='  $operator
     * @return Builder<Model>
     */
    private function bound(Builder $query, string $operator, mixed $value): Builder
    {
        $value = $this->scalar($value);
        $column = $this->qualified($query);

        if ($this->type === 'number') {
            abort_unless(
                preg_match('/^-?\d{1,30}([.,]\d{1,10})?$/', $value) === 1,
                400,
                "Filter {$this->name} takes a number.",
            );

            if (preg_match('/^-?\d{1,9}$/', $value) === 1) {
                return $query->where($column, $operator, (int) $value);
            }

            // A decimal or a number wider than the column fails as a bare parameter, so it is compared as a numeric.
            return $query->whereRaw(
                $this->onColumn($query, ' '.$operator.' ?::numeric'),
                [str_replace(',', '.', $value)],
            );
        }

        try {
            $day = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            $day = null;
        }

        // A day the calendar does not have would otherwise roll over into the next month.
        abort_unless(
            $day instanceof Carbon && $day->toDateString() === $value,
            400,
            "Filter {$this->name} takes a date as YYYY-MM-DD.",
        );

        return $query->whereDate($column, $operator, $day->toDateString());
    }

    /** An address or a network the database can read, so a typo answers 400 and not a failed query. */
    private function networkOf(mixed $value): string
    {
        $network = $this->scalar($value);
        $parts = explode('/', $network, 2);
        $address = $parts[0];
        $prefix = $parts[1] ?? null;
        $bits = str_contains($address, ':') ? 128 : 32;

        abort_unless(
            filter_var($address, FILTER_VALIDATE_IP) !== false
                && ($prefix === null || (ctype_digit($prefix) && (int) $prefix <= $bits)),
            400,
            "Filter {$this->name} takes an address or a network as 10.0.0.0/24.",
        );

        return $network;
    }

    /**
     * A text column holding an empty string is as empty to a reader as one holding nothing.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private function isEmpty(Builder $query, bool $empty): Builder
    {
        $column = $this->qualified($query);
        $text = $this->onColumn($query, '::text');

        return $empty
            ? $query->where(static fn (Builder $either): Builder => $either->whereNull($column)->orWhere($text, '=', ''))
            : $query->whereNotNull($column)->where($text, '<>', '');
    }

    /** @param  callable(Builder<Model>, mixed): mixed  $apply */
    private function callback(string $name, callable $apply): AllowedFilter
    {
        return AllowedFilter::callback($name, static function (Builder $query, mixed $value) use ($apply): void {
            // An address that names the filter with no value switches it off, its default included.
            if (in_array($value, [null, '', []], true)) {
                return;
            }

            $apply($query, $value);
        });
    }

    /**
     * @param  Builder<Model>  $query
     * @param  literal-string  $rest
     * @return Expression<float|int|literal-string>
     */
    private function onColumn(Builder $query, string $rest): Expression
    {
        $column = $query->getQuery()->getGrammar()->wrap($this->qualified($query));

        /** @phpstan-ignore argument.type (the name is a declared column quoted by the grammar, never a reader's text) */
        return new Expression($column.$rest);
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function qualified(Builder $query): string
    {
        return $query->qualifyColumn($this->column ?? $this->name);
    }

    /** A comma separates values only for a select, so the parts the query builder split are joined again. */
    private function scalar(mixed $value): string
    {
        if (is_array($value)) {
            return implode(',', array_map(static fn (mixed $part): string => is_scalar($part) ? (string) $part : '', $value));
        }

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * The values a select asks for, each one a value the filter offers when it declares its options.
     *
     * @return list<string>
     */
    private function values(mixed $value): array
    {
        $offered = $this->options === null
            ? null
            : array_map(static fn (array $option): string => (string) $option['value'], $this->options);
        $values = [];

        foreach (is_array($value) ? $value : [$value] as $part) {
            $one = match (true) {
                is_bool($part) => $part ? 'true' : 'false',
                is_scalar($part) => (string) $part,
                default => null,
            };

            abort_if(
                $one === null || ($offered !== null && ! in_array($one, $offered, true)),
                400,
                "Filter {$this->name} takes only the values it offers.",
            );
            abort_if(
                $offered === null && ! $this->textual && preg_match('/^-?\d{1,18}$/', $one) !== 1,
                400,
                "Filter {$this->name} takes whole numbers.",
            );

            $values[] = $one;
        }

        return $values;
    }

    private function truthy(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
