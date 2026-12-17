<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use App\Models\Enums\Labelled;
use BackedEnum;
use InvalidArgumentException;

final class Options
{
    /**
     * @param  class-string|array<int|string, string>  $source  an enum implementing {@see Labelled}, or `value => label`
     * @return list<array{value: int|string, label: string, tone?: string}>
     */
    public static function from(string|array $source): array
    {
        if (is_array($source)) {
            return array_map(
                static fn (int|string $value, string $label): array => ['value' => $value, 'label' => $label],
                array_keys($source),
                array_values($source),
            );
        }

        if (! is_subclass_of($source, BackedEnum::class) || ! is_subclass_of($source, Labelled::class)) {
            throw new InvalidArgumentException("{$source} is not a backed enum implementing Labelled.");
        }

        return array_map(static function (BackedEnum&Labelled $case): array {
            $option = ['value' => $case->value, 'label' => $case->label()];

            return $case->tone() === null ? $option : [...$option, 'tone' => $case->tone()];
        }, $source::cases());
    }
}
