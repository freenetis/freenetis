<?php

declare(strict_types=1);

namespace App\Domain\Fees\Queries;

use App\Models\EnumType;
use App\Models\EnumTypeName;

/** The type of the fees paid every month: the number of the legacy installation, or its value where that one is not there. */
final class RegularFeeType
{
    public const string VALUE = 'regular member fee';

    private const int LEGACY_ID = 35;

    public function id(): ?int
    {
        $types = EnumType::query()->whereIn(
            'type_id',
            EnumTypeName::query()->where('type_name', EnumTypeName::FEE_TYPES)->select('id'),
        );

        return (clone $types)->find(self::LEGACY_ID)->id
            ?? $types->whereRaw('lower(value) = ?', [self::VALUE])->orderBy('id')->first()?->id;
    }
}
