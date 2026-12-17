<?php

declare(strict_types=1);

namespace App\Support;

/** The one place that turns `array<array-key, mixed>` (query parameters, database rows) into a map with string keys. */
final class StringKeys
{
    /**
     * @param  array<array-key, mixed>  $values
     * @return array<string, mixed>
     */
    public static function of(array $values): array
    {
        $keyed = [];

        foreach ($values as $key => $value) {
            $keyed[(string) $key] = $value;
        }

        return $keyed;
    }
}
