<?php

declare(strict_types=1);

namespace App\Ui\Grid\Filter;

use App\Ui\Grid\Column;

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

        return self::refuseValue($operator, $condition['value'] ?? null);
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
