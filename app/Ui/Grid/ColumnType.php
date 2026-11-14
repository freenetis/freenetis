<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Ui\Grid\Filter\FilterOperator;

/**
 * Čím je sloupec vyplněný, a tím pádem čím se dá filtrovat.
 *
 * Generováno `python3 docs/contract/build.py` — needitovat ručně.
 * Důvody u jednotlivých operátorů jsou v `docs/contract/filters.md`.
 */
enum ColumnType: string
{
    case Bit = 'bit';
    case Boolean = 'boolean';
    case Combo = 'combo';
    case Date = 'date';
    case NetworkAddress = 'network_address';
    case Number = 'number';
    case Select = 'select';
    case SelectNumber = 'select_number';
    case Text = 'text';
    case ValueList = 'value_list';

    /** @return list<FilterOperator> */
    public function operators(): array
    {
        return match ($this) {
            self::Bit => [FilterOperator::BitSet, FilterOperator::BitClear],
            self::Boolean => [FilterOperator::Eq],
            self::Combo => [FilterOperator::Eq, FilterOperator::Neq, FilterOperator::Contains, FilterOperator::NotContains, FilterOperator::In, FilterOperator::NotIn],
            self::Date => [FilterOperator::Eq, FilterOperator::Neq, FilterOperator::Lt, FilterOperator::Lte, FilterOperator::Gt, FilterOperator::Gte, FilterOperator::Between, FilterOperator::IsNull, FilterOperator::NotNull],
            self::NetworkAddress => [FilterOperator::Eq, FilterOperator::Neq, FilterOperator::Contains, FilterOperator::NotContains, FilterOperator::InSubnet, FilterOperator::NotInSubnet, FilterOperator::IsNull, FilterOperator::NotNull],
            self::Number => [FilterOperator::Eq, FilterOperator::Neq, FilterOperator::Lt, FilterOperator::Lte, FilterOperator::Gt, FilterOperator::Gte, FilterOperator::Between, FilterOperator::In, FilterOperator::NotIn, FilterOperator::IsNull, FilterOperator::NotNull],
            self::Select => [FilterOperator::Eq, FilterOperator::Neq, FilterOperator::In, FilterOperator::NotIn, FilterOperator::IsNull, FilterOperator::NotNull],
            self::SelectNumber => [FilterOperator::Eq, FilterOperator::Neq, FilterOperator::Lt, FilterOperator::Lte, FilterOperator::Gt, FilterOperator::Gte, FilterOperator::In, FilterOperator::NotIn],
            self::Text => [FilterOperator::Contains, FilterOperator::NotContains, FilterOperator::Eq, FilterOperator::Neq, FilterOperator::StartsWith, FilterOperator::EndsWith, FilterOperator::IsNull, FilterOperator::NotNull],
            self::ValueList => [FilterOperator::HasAny, FilterOperator::IsNull, FilterOperator::NotNull],
        };
    }
}
