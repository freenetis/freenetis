<?php

declare(strict_types=1);

namespace App\Domain\Fees\Queries;

use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Fee;

/** What an operator asks at the entrance today, offered to a new member. */
final class EntranceFee
{
    private const string VALUE = 'entrance fee';

    private const int LEGACY_ID = 36;

    public function today(int $operator): float
    {
        $types = EnumType::query()
            ->whereIn('type_id', EnumTypeName::query()->where('type_name', EnumTypeName::FEE_TYPES)->select('id'))
            ->where(static fn ($type) => $type->whereKey(self::LEGACY_ID)->orWhereRaw('lower(value) = ?', [self::VALUE]));
        $today = now()->toDateString();
        $fee = Fee::query()->where('operator_id', $operator)->whereIn('type_id', $types->select('id'))
            ->where('from', '<=', $today)->where('to', '>=', $today)
            ->orderBy('id')->value('fee');

        return is_numeric($fee) ? (float) $fee : 0.0;
    }
}
