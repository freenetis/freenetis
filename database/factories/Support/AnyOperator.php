<?php

declare(strict_types=1);

namespace Database\Factories\Support;

use App\Models\Operator;

/** Records made without saying whose they are belong to one operator, or the keys between them would refuse them. */
final class AnyOperator
{
    public static function id(): int
    {
        return Operator::query()->orderBy('id')->first()->id ?? Operator::factory()->createOne()->id;
    }
}
