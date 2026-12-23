<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use App\Support\Database\ColumnExpression;
use App\Support\Database\TextMatch;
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
 * `filter[name][contains][0]=a&filter[name][not_contains][0]=b`. All conditions hold together, except the values
 * under `one_of` (any of them) and `not_one_of` (none of them), which a text or a number filter offers for values
 * picked from the column, `not_one_of` whether or not the table offers the other negative ones. The type of the filter
 * says which operations it has; the other negative ones and the ones for empty values only where the table offers them.
 */
final class Filter
{
    private const array NEGATIONS = [
        'contains' => 'not_contains',
        'is' => 'is_not',
        'in' => 'not_in',
    ];

    private const array PICKED = ['one_of', 'not_one_of'];

    /** The most values one `one_of` or `not_one_of` takes, as many as the list of a column's values shows. */
    public const int MOST_PICKED = 100;

    private const array COMPARISONS = ['eq' => '=', 'neq' => '<>', 'lt' => '<', 'lte' => '<=', 'gt' => '>', 'gte' => '>='];

    private ?string $column = null;

    private bool $exact = false;

    private bool $partOnly = false;

    private bool $negatable = false;

    private bool $textual = false;

    private bool $emptiable = false;

    private bool $offersValues = false;

    private ?string $shownBy = null;

    /** @var (Closure(Builder<Model>, string, int): list<array{value: string|null, count: int}>)|null */
    private ?Closure $valuesFrom = null;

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
     * Offers the values of its column to be picked, through `GET {resource}/filters/{name}/values`, and asks them
     * first. Only for a column the listing shows as it stands in the database, the same in every row.
     *
     * @param  string|null  $shownBy  the column the values are read in, when it is not one of the filter's own name
     */
    public function offersValues(?string $shownBy = null): self
    {
        $this->offersValues = true;
        $this->shownBy = $shownBy;

        return $this;
    }

    /**
     * Offers values to be picked under a filter asked by something that is no column (`via`), which then takes the
     * picked ones together under `one_of` and `not_one_of`.
     *
     * @param  Closure(Builder<Model>, string, int): list<array{value: string|null, count: int}>  $values  of the rows, narrowed by what was typed, at most so many
     */
    public function offersValuesFrom(Closure $values): self
    {
        $this->offersValues = true;
        $this->valuesFrom = $values;

        return $this;
    }

    /** The column a reader has to have to be offered the values, null where the filter itself is enough. */
    public function shownBy(): ?string
    {
        return $this->valuesFrom instanceof Closure ? null : $this->shownBy ?? $this->name;
    }

    public function isOfferingValues(): bool
    {
        if ($this->offersValues && ! $this->picks()) {
            throw new LogicException("Filter {$this->name} offers values only as a text or a number of its own column.");
        }

        return $this->offersValues;
    }

    /**
     * Searches by something that is not a column of the query; it is handed every operation the filter offers,
     * `empty` and `not_empty` with `['1']`. A select hands over its checked values, a boolean `['1']` or `['0']`,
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
            'number' => ['eq', 'neq', 'lt', 'lte', 'gt', 'gte'],
            'date' => ['eq', 'neq', 'lt', 'lte', 'gt', 'gte'],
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

        $first = $this->isOfferingValues();

        if ($this->picks()) {
            $own = $first ? [...self::PICKED, ...$own] : [...$own, ...self::PICKED];
        }

        return $this->emptiable || $this->type === 'empty' ? [...$own, 'empty', 'not_empty'] : $own;
    }

    /** Whether the filter takes values picked from its column: a text or a number compared by itself. */
    private function picks(): bool
    {
        return in_array($this->type, ['text', 'number'], true) && ! $this->partOnly
            && (! $this->via instanceof Closure || $this->valuesFrom instanceof Closure);
    }

    /** @return list<AllowedFilter> */
    public function allowed(): array
    {
        // The filter splits the values of a select itself: in any other value a comma is what the reader typed.
        $filter = AllowedFilter::callback($this->name, function (Builder $query, mixed $asked): void {
            $this->ask($query, $asked);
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

    /** Why the filter does not take a condition, or null when it does; the listing and a saved view ask alike. */
    public function refusal(string $operation, string $value): ?string
    {
        if (! in_array($operation, $this->operations(), true)) {
            return "Filter {$this->name} offers only: ".implode(', ', $this->operations()).'.';
        }

        if ($operation === 'empty' || $operation === 'not_empty') {
            return $value === '1' ? null : "Filter {$this->name} takes 1 under {$operation}.";
        }

        return match (true) {
            $this->type === 'select' => $this->refusedValues($value),
            $this->type === 'boolean' => in_array($value, ['1', '0', 'true', 'false'], true)
                ? null
                : "Filter {$this->name} takes 1 or 0.",
            // A filter that searches by something else takes the value as typed.
            $this->via instanceof Closure => null,
            $this->type === 'number' => preg_match('/^-?\d{1,30}([.,]\d{1,10})?$/', $value) === 1
                ? null
                : "Filter {$this->name} takes a number.",
            $this->type === 'date' => $this->day($value) instanceof Carbon
                ? null
                : "Filter {$this->name} takes a date as YYYY-MM-DD.",
            $this->type === 'network' => $this->isNetwork($value)
                ? null
                : "Filter {$this->name} takes an address or a network as 10.0.0.0/24.",
            default => null,
        };
    }

    /** A condition as far as the filter still takes it: a select keeps the values it still offers. */
    public function narrowed(string $operation, string $value): ?string
    {
        if ($this->type !== 'select' || $operation === 'empty' || $operation === 'not_empty'
            || ! in_array($operation, $this->operations(), true)) {
            return $this->refusal($operation, $value) === null ? $value : null;
        }

        $kept = array_filter(explode(',', $value), fn (string $one): bool => $this->refusedValues($one) === null);

        return $kept === [] ? null : implode(',', $kept);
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
        $refusal = $this->refusal($operation, $value);

        if ($refusal !== null) {
            abort(400, $refusal);
        }

        if (! $this->via instanceof Closure && ($operation === 'empty' || $operation === 'not_empty')) {
            $this->isEmpty($query, $operation === 'empty');

            return;
        }

        if ($this->via instanceof Closure) {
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
                ? $query->where(static fn (Builder $not): Builder => $not
                    ->whereNot($column, '<<=', $value)
                    ->orWhereNull($column))
                : $query->where($column, '<<=', $value),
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
     * Each condition on its own, the values picked under one operation together.
     *
     * @param  Builder<Model>  $query
     */
    private function ask(Builder $query, mixed $asked): void
    {
        $picked = [];

        foreach ($this->conditions($asked) as [$operation, $value]) {
            if (! in_array($operation, self::PICKED, true)) {
                $this->apply($query, $operation, $value);

                continue;
            }

            $refusal = $this->refusal($operation, $value);
            abort_if($refusal !== null, 400, (string) $refusal);
            $picked[$operation][] = $value;
        }

        foreach ($picked as $operation => $values) {
            abort_if(count($values) > self::MOST_PICKED, 400, "Filter {$this->name} takes at most ".self::MOST_PICKED." values under {$operation}.");
            $this->via instanceof Closure
                ? ($this->via)($query, $operation, $values)
                : $this->picked($query, $values, $operation === 'not_one_of');
        }
    }

    /**
     * Values picked from the column: a number as a number, a text as it stands without its outer spaces, which the
     * address loses. A row with nothing in the column is none of them.
     *
     * @param  Builder<Model>  $query
     * @param  list<string>  $values
     * @return Builder<Model>
     */
    private function picked(Builder $query, array $values, bool $negated): Builder
    {
        $column = $this->qualified($query);
        $any = $this->type === 'number'
            ? function (Builder $any) use ($values): void {
                $whole = array_values(array_filter($values, static fn (string $one): bool => preg_match('/^-?\d{1,9}$/', $one) === 1));

                if ($whole !== []) {
                    $any->whereIntegerInRaw($this->qualified($any), array_map(intval(...), $whole));
                }

                // A decimal or a number wider than the column fails as a bare parameter, so it is compared as a numeric.
                foreach (array_diff($values, $whole) as $other) {
                    $any->whereRaw($this->onColumn($any, ' = ?::numeric'), [str_replace(',', '.', $other)], 'or');
                }
            }
        : fn (Builder $any): Builder => $any->whereIn($this->trimmed($any), $values);

        return $negated
            ? $query->where(static fn (Builder $not): Builder => $not->whereNot($any)->orWhereNull($column))
            : $query->where($any);
    }

    /**
     * What the column holds as a value to pick: a number as it is, a text without its outer spaces and an empty one
     * as nothing, as the address cannot ask it otherwise.
     *
     * @param  Builder<Model>  $query
     * @return Expression<float|int|literal-string>
     */
    public function valueOf(Builder $query): Expression
    {
        if ($this->type === 'number') {
            /** @phpstan-ignore argument.type (the name is a declared column quoted by the grammar, never a reader's text) */
            return new Expression($query->getQuery()->getGrammar()->wrap($this->qualified($query)));
        }

        /** @phpstan-ignore argument.type (built from a declared column quoted by the grammar, never a reader's text) */
        return new Expression('nullif('.$this->trimmed($query)->getValue($query->getQuery()->getGrammar()).", '')");
    }

    /**
     * The values offered among the rows of the query, narrowed by what was typed.
     *
     * @param  Builder<Model>  $query
     * @return list<array{value: string|null, count: int}>
     */
    public function valuesOffered(Builder $query, string $part, int $most, bool $severalRowsEach): array
    {
        if ($this->valuesFrom instanceof Closure) {
            return ($this->valuesFrom)($query, $part, $most);
        }

        if ($part !== '') {
            TextMatch::like($query, $this->target($query), $part);
        }

        return $this->valuesAmong($query, $most, $severalRowsEach);
    }

    /**
     * The values of the column among the rows of the query, each with how many rows hold it, in their order with
     * nothing last as the database orders them.
     *
     * @param  Builder<Model>  $query
     * @param  bool  $severalRowsEach  one record may have several rows, and is counted once
     * @return list<array{value: string|null, count: int}>
     */
    private function valuesAmong(Builder $query, int $most, bool $severalRowsEach = false): array
    {
        $value = $this->valueOf($query)->getValue($query->getQuery()->getGrammar());
        // A number is listed as the database writes it and ordered as a number.
        $written = $this->type === 'number' ? $value.'::text' : $value;
        /** @phpstan-ignore argument.type (built from a declared column quoted by the grammar, never a reader's text) */
        $listed = new Expression($written.' as value');
        /** @phpstan-ignore argument.type (built from a declared column quoted by the grammar, never a reader's text) */
        $sorted = new Expression($value.' as sort');
        // Counted over the rows as the listing has them, whatever the query groups or joins.
        $rows = $query->toBase()->reorder()->select([$listed, $sorted]);

        if ($severalRowsEach) {
            $rows->addSelect($query->getModel()->getQualifiedKeyName().' as record');
        }

        return array_values($query->getQuery()->newQuery()
            ->fromSub($rows, 'listed')
            ->select('value')
            ->selectRaw($severalRowsEach ? 'count(distinct record) as count' : 'count(*) as count')
            ->groupBy('value', 'sort')
            ->orderBy('sort')
            ->limit($most)
            ->get()
            ->map(static fn (object $row): array => [
                'value' => isset($row->value) && is_scalar($row->value) ? (string) $row->value : null,
                'count' => isset($row->count) && is_numeric($row->count) ? (int) $row->count : 0,
            ])
            ->all());
    }

    /**
     * The text of the column without what Laravel trims off a value the reader sends.
     *
     * @param  Builder<Model>  $query
     */
    private function trimmed(Builder $query): ColumnExpression
    {
        return TextMatch::trimmed($this->qualified($query));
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
        $at = $whole ? 'whole' : 'anywhere';

        if (! in_array($operation, self::NEGATIONS, true)) {
            return TextMatch::like($query, $column, $value, $at);
        }

        // A row with nothing in the column does not hold the text either.
        return $query->where(fn (Builder $not): Builder => TextMatch::notLike($not, $column, $value, $at)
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
            if (preg_match('/^-?\d{1,9}$/', $value) === 1) {
                return $query->where($column, $operator, (int) $value);
            }

            // A decimal or a number wider than the column fails as a bare parameter, so it is compared as a numeric.
            return $query->whereRaw(
                $this->onColumn($query, ' '.$operator.' ?::numeric'),
                [str_replace(',', '.', $value)],
            );
        }

        return $query->whereDate($column, $operator, (string) $this->day($value)?->toDateString());
    }

    /** A day the calendar has, so one that does not never rolls over into the next month. */
    private function day(string $value): ?Carbon
    {
        try {
            $day = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            return null;
        }

        // The database has no year before the first.
        return $day instanceof Carbon && $day->toDateString() === $value && $day->year >= 1 ? $day : null;
    }

    /** An address or a network the database can read, so a typo answers 400 and not a failed query. */
    private function isNetwork(string $network): bool
    {
        $parts = explode('/', $network, 2);
        $address = $parts[0];
        $prefix = $parts[1] ?? null;
        $bits = str_contains($address, ':') ? 128 : 32;

        return filter_var($address, FILTER_VALIDATE_IP) !== false
            && ($prefix === null || (ctype_digit($prefix) && (int) $prefix <= $bits));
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
     * The column the filter asks, named as the query knows it.
     *
     * @param  Builder<Model>  $query
     */
    public function target(Builder $query): string
    {
        return $this->qualified($query);
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function qualified(Builder $query): string
    {
        return $query->qualifyColumn($this->column ?? $this->name);
    }

    /**
     * The values a select asks for, divided by commas.
     *
     * @return list<string>
     */
    private function values(string $value): array
    {
        return explode(',', $value);
    }

    /** Why a select does not take the values, each one it offers when it declares its options. */
    private function refusedValues(string $value): ?string
    {
        $offered = $this->options === null
            ? null
            : array_map(static fn (array $option): string => (string) $option['value'], $this->options);

        foreach (explode(',', $value) as $one) {
            if ($offered !== null && ! in_array($one, $offered, true)) {
                return "Filter {$this->name} takes only the values it offers.";
            }

            if ($offered === null && ! $this->textual && preg_match('/^-?\d{1,18}$/', $one) !== 1) {
                return "Filter {$this->name} takes whole numbers.";
            }
        }

        return null;
    }

    private function truth(string $value): bool
    {
        return $value === '1' || $value === 'true';
    }
}
