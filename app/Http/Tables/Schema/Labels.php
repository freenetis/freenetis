<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use Illuminate\Support\Facades\Lang;

/** A text comes from the agenda's own language file, or from the one every agenda shares. */
final class Labels
{
    public static function of(string $translations, string $group, string $name): string
    {
        $own = "{$translations}.{$group}.{$name}";

        return (string) __(Lang::has($own) ? $own : "tables.{$group}.{$name}");
    }
}
