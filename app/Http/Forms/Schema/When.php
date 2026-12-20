<?php

declare(strict_types=1);

namespace App\Http\Forms\Schema;

use BackedEnum;
use InvalidArgumentException;

/**
 * When a field applies. The shape is the legacy one; the comparison is the frontend's `when.ts`, and both read
 * the case table in `tests/Contract/when-cases.json`: values compare as text, `true` as "1" and `false` as "0",
 * a list matches when one of its items does, and a field present but holding `null` or `[]` holds "".
 */
final class When
{
    /**
     * @param  'equals'|'not_equals'|'in'|'not_in'|'empty'|'all'|'any'  $operator
     * @param  list<When>  $parts
     */
    private function __construct(
        private readonly string $operator,
        private readonly ?string $field = null,
        private readonly mixed $expected = null,
        private readonly array $parts = [],
    ) {}

    public static function field(string $name): WhenField
    {
        return new WhenField($name);
    }

    /** @internal through {@see WhenField} */
    public static function compare(string $operator, string $field, mixed $expected): self
    {
        if (! in_array($operator, ['equals', 'not_equals', 'in', 'not_in', 'empty'], true)) {
            throw new InvalidArgumentException("Unknown condition {$operator}.");
        }

        return new self($operator, $field, self::plain($expected));
    }

    public static function all(When ...$parts): self
    {
        return self::joined('all', array_values($parts));
    }

    public static function any(When ...$parts): self
    {
        return self::joined('any', array_values($parts));
    }

    /**
     * Reads a condition as the description carries it; the case table is written that way.
     *
     * @param  array<mixed>  $condition
     */
    public static function fromArray(array $condition): self
    {
        foreach (['all', 'any'] as $join) {
            if (isset($condition[$join]) && is_array($condition[$join])) {
                return self::joined($join, array_values(array_map(
                    static fn (mixed $part): self => self::fromArray(is_array($part) ? $part : []),
                    $condition[$join],
                )));
            }
        }

        $field = $condition['field'] ?? null;

        if (! is_string($field) || $field === '') {
            throw new InvalidArgumentException('A condition names the field it asks.');
        }

        foreach (['equals', 'not_equals', 'in', 'not_in', 'empty'] as $operator) {
            if (array_key_exists($operator, $condition)) {
                return self::compare($operator, $field, $condition[$operator]);
            }
        }

        throw new InvalidArgumentException("The condition on {$field} says nothing.");
    }

    /** @param  array<array-key, mixed>  $values  the stored record overlaid with the input */
    public function holds(array $values): bool
    {
        if ($this->operator === 'all') {
            return array_all($this->parts, static fn (When $part): bool => $part->holds($values));
        }

        if ($this->operator === 'any') {
            return array_any($this->parts, static fn (When $part): bool => $part->holds($values));
        }

        $field = (string) $this->field;
        $held = array_key_exists($field, $values) && ($values[$field] === null || $values[$field] === [])
            ? ['']
            : self::comparable($values[$field] ?? null);

        if ($this->operator === 'empty') {
            $isEmpty = array_all($held, static fn (string $value): bool => $value === '');

            return $this->expected === true ? $isEmpty : ! $isEmpty;
        }

        $expected = self::comparable($this->expected);
        $matches = array_any($held, static fn (string $value): bool => in_array($value, $expected, true));

        return in_array($this->operator, ['equals', 'in'], true) ? $matches : ! $matches;
    }

    /** @return list<string> */
    public function fields(): array
    {
        if ($this->field !== null) {
            return [$this->field];
        }

        return array_values(array_unique(array_merge(...array_map(static fn (When $part): array => $part->fields(), $this->parts))));
    }

    /** @return array<string, mixed> */
    public function toMeta(): array
    {
        if ($this->operator === 'all' || $this->operator === 'any') {
            return [$this->operator => array_map(static fn (When $part): array => $part->toMeta(), $this->parts)];
        }

        return ['field' => $this->field, $this->operator => $this->expected];
    }

    /** @param  list<When>  $parts */
    private static function joined(string $operator, array $parts): self
    {
        if ($parts === []) {
            throw new InvalidArgumentException("An {$operator} condition joins at least one.");
        }

        return new self($operator === 'all' ? 'all' : 'any', parts: $parts);
    }

    private static function plain(mixed $value): mixed
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        return is_array($value) ? array_values(array_map(self::plain(...), $value)) : $value;
    }

    /** @return list<string> */
    private static function comparable(mixed $value): array
    {
        $items = is_array($value) && array_is_list($value) ? $value : [$value];
        $texts = [];

        foreach ($items as $item) {
            if ($item === null) {
                continue;
            }

            $texts[] = self::text($item);
        }

        return $texts;
    }

    private static function text(mixed $item): string
    {
        if (is_bool($item)) {
            return $item ? '1' : '0';
        }

        if ($item instanceof BackedEnum) {
            return (string) $item->value;
        }

        if (is_array($item)) {
            $picked = $item['id'] ?? $item['value'] ?? '';

            return is_scalar($picked) ? self::text($picked) : '';
        }

        return is_scalar($item) ? (string) $item : '';
    }
}
