<?php

declare(strict_types=1);

namespace App\Ui\Grid\Filter;

use App\Ui\Grid\Column;
use App\Ui\Grid\ColumnType;

/**
 * Přečte filtr z URL nebo z uloženého pohledu a ověří ho proti deklaraci.
 *
 * Bezpečnostní pravidlo kapitoly 5.2.4: podmínky se přikládají **nad**
 * dotaz, který už respektuje oprávnění. Proto smí filtrovat jen sloupec,
 * který se k tomu přihlásil — výčet jde zúžit, nikdy rozšířit.
 */
final class FilterParser
{
    /**
     * @param  array<string, mixed>  $raw
     * @param  array<string, Column>  $columns
     */
    public static function parse(array $raw, array $columns): ParsedFilter
    {
        $wanted = $raw['match'] ?? null;
        $match = (is_string($wanted) ? FilterMatch::tryFrom($wanted) : null) ?? FilterMatch::All;
        $conditions = $raw['conditions'] ?? [];

        if (! is_array($conditions)) {
            return new ParsedFilter(new Filter([], $match), [
                ['condition' => $conditions, 'reason' => 'podmínky nejsou seznam'],
            ]);
        }

        $accepted = [];
        $rejected = [];

        foreach ($conditions as $one) {
            $reason = is_array($one) ? self::refuse($one, $columns) : 'podmínka není objekt';

            if ($reason !== null) {
                $rejected[] = ['condition' => $one, 'reason' => $reason];

                continue;
            }

            /** @var array{field: string, op: string, value?: mixed} $one */
            $accepted[] = new Condition(
                $one['field'],
                FilterOperator::from($one['op']),
                $one['value'] ?? null,
            );
        }

        return new ParsedFilter(new Filter($accepted, $match), $rejected);
    }

    /**
     * @param  array<array-key, mixed>  $condition
     * @param  array<string, Column>  $columns
     * @return string|null důvod odmítnutí, nebo `null` když je podmínka v pořádku
     */
    private static function refuse(array $condition, array $columns): ?string
    {
        $field = $condition['field'] ?? null;
        $operator = is_string($condition['op'] ?? null) ? FilterOperator::tryFrom($condition['op']) : null;

        if (! is_string($field) || ! isset($columns[$field])) {
            return 'takový sloupec grid neposílá';
        }

        $column = $columns[$field];

        if (! $column->isFilterable()) {
            return 'sloupec `'.$field.'` se filtrovat nedá';
        }

        if (! $operator instanceof FilterOperator) {
            return 'neznámý operátor';
        }

        if (! in_array($operator, $column->columnType()->operators(), true)) {
            return 'operátor `'.$operator->value.'` není pro typ `'.$column->columnType()->value.'`';
        }

        $value = $condition['value'] ?? null;

        return self::refuseValue($operator, $value) ?? self::refuseType($column, $operator, $value);
    }

    /**
     * Hodnota, kterou sloupec nemůže mít.
     *
     * Podmínka se přikládá k dotazu jako vázaná hodnota, takže `id`
     * rovno `abc` není dotaz, ale `SQLSTATE 22P02` a chyba serveru —
     * z adresy i z uloženého pohledu, který se mezitím rozešel se
     * sloupcem. `incomplete_filter` je přesně na to: podmínku, kterou
     * grid nemůže splnit, odmítne a řekne proč.
     */
    private static function refuseType(Column $column, FilterOperator $operator, mixed $value): ?string
    {
        if (in_array($operator, [FilterOperator::IsNull, FilterOperator::NotNull], true)) {
            return null;
        }

        // `Select` tu není: je to výčet, který může být číselný i textový,
        // a typ sloupce to neřekne. Číselný výčet se proto deklaruje jako
        // `SelectNumber` — jinak by `type = 'abc'` spadlo stejně jako `id`.
        return match ($column->columnType()) {
            ColumnType::Number, ColumnType::SelectNumber,
            ColumnType::ValueList, ColumnType::Bit => self::everyValue(
                $value,
                static fn (mixed $one): bool => is_numeric($one),
                'číslo',
            ),
            ColumnType::Date => self::everyValue($value, self::isDate(...), 'datum'),
            ColumnType::Boolean => self::everyValue($value, self::isBoolean(...), 'ano nebo ne'),
            default => null,
        };
    }

    /**
     * @param  callable(mixed): bool  $accepts
     * @return string|null důvod odmítnutí, nebo `null` když hodnota projde
     */
    private static function everyValue(mixed $value, callable $accepts, string $expected): ?string
    {
        foreach (is_array($value) ? $value : [$value] as $one) {
            if (! $accepts($one)) {
                return 'sloupec čeká '.$expected;
            }
        }

        return null;
    }

    private static function isDate(mixed $value): bool
    {
        return is_string($value) && strtotime($value) !== false;
    }

    private static function isBoolean(mixed $value): bool
    {
        return is_bool($value) || in_array($value, ['0', '1', 0, 1, 'true', 'false'], true);
    }

    private static function refuseValue(FilterOperator $operator, mixed $value): ?string
    {
        $expected = $operator->values();

        if ($expected === null) {
            return is_array($value) && $value !== [] ? null : 'operátor `'.$operator->value.'` čeká výčet hodnot';
        }

        if ($expected === 0) {
            return null;
        }

        if ($expected === 1) {
            return is_scalar($value) ? null : 'operátor `'.$operator->value.'` čeká jednu hodnotu';
        }

        return is_array($value) && count($value) === $expected
            ? null
            : 'operátor `'.$operator->value.'` čeká '.$expected.' hodnoty';
    }
}
