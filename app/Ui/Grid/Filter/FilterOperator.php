<?php

declare(strict_types=1);

namespace App\Ui\Grid\Filter;

/**
 * Operátory filtru gridu.
 *
 * Generováno `python3 docs/contract/build.py` — needitovat ručně.
 * Převodní tabulka na číselník staré verze je v `docs/contract/filters.md`.
 */
enum FilterOperator: string
{
    case Eq = 'eq';
    case Neq = 'neq';
    case Lt = 'lt';
    case Lte = 'lte';
    case Gt = 'gt';
    case Gte = 'gte';
    case Contains = 'contains';
    case NotContains = 'not_contains';
    case StartsWith = 'starts_with';
    case EndsWith = 'ends_with';
    case In = 'in';
    case NotIn = 'not_in';
    case Between = 'between';
    case IsNull = 'is_null';
    case NotNull = 'not_null';
    case BitSet = 'bit_set';
    case BitClear = 'bit_clear';
    case InSubnet = 'in_subnet';
    case NotInSubnet = 'not_in_subnet';
    case HasAny = 'has_any';

    /** Kolik hodnot operátor bere; `null` znamená libovolně mnoho. */
    public function values(): ?int
    {
        return match ($this) {
            self::IsNull, self::NotNull => 0,
            self::Eq, self::Neq, self::Lt, self::Lte, self::Gt, self::Gte, self::Contains, self::NotContains, self::StartsWith, self::EndsWith, self::BitSet, self::BitClear, self::InSubnet, self::NotInSubnet, self::HasAny => 1,
            self::Between => 2,
            self::In, self::NotIn => null,
        };
    }
}
