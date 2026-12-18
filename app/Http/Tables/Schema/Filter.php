<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Carbon;
use LogicException;
use Spatie\QueryBuilder\AllowedFilter;
use Throwable;

/**
 * A filter is asked by conditions, each an operation and a value, and the same filter may be asked several times:
 * `filter[name][contains][0]=a&filter[name][not_contains][0]=b`. All conditions hold together. The type of the
 * filter says which operations it has; the negative ones and the ones for empty values only where the table offers them.
 */
final class Filter
{
    private const array NEGATIONS = [
        'contains' => 'not_contains',
        'is' => 'is_not',
        'in' => 'not_in',
    ];

    private const array COMPARISONS = ['eq' => '=', 'neq' => '<>', 'lt' => '<', 'lte' => '<=', 'gt' => '>', 'gte' => '>='];

    private ?string $column = null;

    private bool $exact = false;

    private bool $partOnly = false;

    private bool $negatable = false;

    private bool $textual = false;

    private bool $emptiable = false;

    /** @var (Closure(Builder<Model>, string, list<string>): mixed)|null */
    private ?Closure $via = null;

    /** @var list<array{operation: string, value: string}> */
    private array $default = [];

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

    /** A filter that only asks whether the column holds anything. */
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

    /** A text filter that matches the whole value only, never a part of it. */
    public function exact(): self
    {
        $this->exact = true;

        return $this;
    }

    /** A text filter that searches a part only: its column holds several values written into one. */
    public function partOnly(): self
    {
        $this->partOnly = true;

        return $this;
    }

    /** A select without options takes whole numbers unless its column holds text. */
    public function ofText(): self
    {
        $this->textual = true;

        return $this;
    }

    /** Offers the negative operations: `not_contains`, `is_not`, `not_in`. */
    public function negatable(): self
    {
        $this->negatable = true;

        return $this;
    }

    /** Offers `empty` and `not_empty` beside the filter's own operations. */
    public function emptiable(): self
    {
        $this->emptiable = true;

        return $this;
    }

    /**
     * Searches by something that is not a column of the query; it is handed every operation the filter offers
     * but `empty` and `not_empty`. A select hands over its checked values, a boolean `['1']` or `['0']`,
     * any other type the one value typed.
     *
     * @param  Closure(Builder<Model>, string, list<string>): mixed  $apply  the query, the operation and the values
     */
    public function via(Closure $apply): self
    {
        $this->via = $apply;

        return $this;
    }

    /** A condition that holds until the address names the filter; called again, it adds another. */
    public function default(string $operation, int|string $value): self
    {
        $this->default[] = ['operation' => $operation, 'value' => (string) $value];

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

    /**
     * The operations the filter offers, the one a reader most likely means first.
     *
     * @return list<string>
     */
    public function operations(): array
    {
        $own = match ($this->type) {
            'text' => match (true) {
                $this->exact => ['is'],
                $this->partOnly => ['contains'],
                default => ['contains', 'is'],
            },
            'select', 'boolean' => ['is'],
            'number', 'date' => ['eq', 'neq', 'lt', 'lte', 'gt', 'gte'],
            'network' => ['in'],
            default => [],
        };

        if ($this->negatable) {
            $own = array_merge(...array_map(
                static fn (string $operation): array => isset(self::NEGATIONS[$operation])
                    ? [$operation, self::NEGATIONS[$operation]]
                    : [$operation],
                $own,
            ));
        }

        return $this->emptiable || $this->type === 'empty' ? [...$own, 'empty', 'not_empty'] : $own;
    }

    /** @return list<AllowedFilter> */
    public function allowed(): array
    {
        // The filter splits the values of a select itself: in any other value a comma is what the reader typed.
        $filter = AllowedFilter::callback($this->name, function (Builder $query, mixed $asked): void {
            foreach ($this->conditions($asked) as [$operation, $value]) {
                $this->apply($query, $operation, $value);
            }
        })->delimiter('');

        if ($this->default !== []) {
            $default = [];
            $offered = $this->operations();

            foreach ($this->default as $condition) {
                if (! in_array($condition['operation'], $offered, true)) {
                    throw new LogicException("Filter {$this->name} has a default by an operation it does not offer.");
                }

                $default[$condition['operation']][] = $condition['value'];
            }

            $filter->default($default);
        }

        return [$filter];
    }

    /** @return array<string, mixed> */
    public function toMeta(string $label): array
    {
        return array_filter([
            'name' => $this->name,
            'label' => $label,
            'type' => $this->type,
            'operations' => $this->operations(),
            'options' => $this->options,
            'default' => $this->default === [] ? null : $this->default,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * The conditions an address asks of the filter. Named with no value, the filter asks nothing and its default
     * is off; anything that is not a list of values under an operation the filter offers answers 400.
     *
     * @return list<array{string, string}>
     */
    private function conditions(mixed $asked): array
    {
        if (in_array($asked, [null, '', []], true)) {
            return [];
        }

        abort_unless(is_array($asked), 400, "Filter {$this->name} is asked as filter[{$this->name}][operation][0]=value.");

        $offered = $this->operations();
        $conditions = [];

        foreach ($asked as $operation => $values) {
            abort_unless(
                is_string($operation) && in_array($operation, $offered, true),
                400,
                "Filter {$this->name} offers only: ".implode(', ', $offered).'.',
            );
            abort_unless(is_array($values), 400, "Filter {$this->name} takes a list of values under {$operation}.");

            foreach ($values as $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                // The query builder reads the words true and false as booleans; here they are what was typed.
                $value = is_bool($value) ? ($value ? 'true' : 'false') : $value;

                abort_unless(is_scalar($value), 400, "Filter {$this->name} takes plain values.");

                $conditions[] = [$operation, (string) $value];
            }
        }

        return $conditions;
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function apply(Builder $query, string $operation, string $value): void
    {
        if ($operation === 'empty' || $operation === 'not_empty') {
            abort_unless($value === '1', 400, "Filter {$this->name} takes 1 under {$operation}.");
            $this->isEmpty($query, $operation === 'empty');

            return;
        }

        if ($this->via !== null) {
            ($this->via)($query, $operation, match ($this->type) {
                'select' => $this->values($value),
                'boolean' => [$this->truth($value) ? '1' : '0'],
                default => [$value],
            });

            return;
        }

        $column = $this->qualified($query);
        $negated = in_array($operation, self::NEGATIONS, true);

        match ($this->type) {
            'select' => $this->oneOf($query, $column, $this->values($value), $negated),
            'boolean' => $query->where($column, $this->truth($value)),
            'number', 'date' => $this->compare($query, self::COMPARISONS[$operation], $value),
            'network' => $negated
                ? $query->where(fn (Builder $not): Builder => $not
                    ->whereNot($column, '<<=', $this->networkOf($value))
                    ->orWhereNull($column))
                : $query->where($column, '<<=', $this->networkOf($value)),
            default => $this->matchText($query, $column, $value, $operation),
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
     * The whole value is compared whatever the case, as a part of it is.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private function matchText(Builder $query, string $column, string $value, string $operation): Builder
    {
        $whole = $operation === 'is' || $operation === 'is_not';
        $needle = addcslashes($value, '%_\\');
        $needle = $whole ? $needle : '%'.$needle.'%';

        if (! in_array($operation, self::NEGATIONS, true)) {
            return $query->where($column, 'ilike', $needle);
        }

        // A row with nothing in the column does not hold the text either.
        return $query->where(fn (Builder $not): Builder => $not
            ->whereNot($column, 'ilike', $needle)
            ->orWhereNull($column));
    }

    /**
     * @param  Builder<Model>  $query
     * @param  '<'|'<='|'<>'|'='|'>'|'>='  $operator
     * @return Builder<Model>
     */
    private function compare(Builder $query, string $operator, string $value): Builder
    {
        if ($operator !== '<>') {
            return $this->bound($query, $operator, $value);
        }

        // A row with nothing in the column is not that value either.
        $column = $this->qualified($query);

        return $query->where(fn (Builder $not): Builder => $this->bound($not, '<>', $value)->orWhereNull($column));
    }

    /**
     * @param  Builder<Model>  $query
     * @param  '<'|'<='|'<>'|'='|'>'|'>='  $operator
     * @return Builder<Model>
     */
    private function bound(Builder $query, string $operator, string $value): Builder
    {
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
            // The database has no year before the first.
            $day instanceof Carbon && $day->toDateString() === $value && $day->year >= 1,
            400,
            "Filter {$this->name} takes a date as YYYY-MM-DD.",
        );

        return $query->whereDate($column, $operator, $day->toDateString());
    }

    /** An address or a network the database can read, so a typo answers 400 and not a failed query. */
    private function networkOf(string $network): string
    {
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

    /**
     * The values a select asks for, divided by commas, each one a value the filter offers when it declares its options.
     *
     * @return list<string>
     */
    private function values(string $value): array
    {
        $offered = $this->options === null
            ? null
            : array_map(static fn (array $option): string => (string) $option['value'], $this->options);
        $values = explode(',', $value);

        foreach ($values as $one) {
            abort_if(
                $offered !== null && ! in_array($one, $offered, true),
                400,
                "Filter {$this->name} takes only the values it offers.",
            );
            abort_if(
                $offered === null && ! $this->textual && preg_match('/^-?\d{1,18}$/', $one) !== 1,
                400,
                "Filter {$this->name} takes whole numbers.",
            );
        }

        return $values;
    }

    private function truth(string $value): bool
    {
        abort_unless(in_array($value, ['1', '0', 'true', 'false'], true), 400, "Filter {$this->name} takes 1 or 0.");

        return $value === '1' || $value === 'true';
    }
}
