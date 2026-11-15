<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Hodnota z řádku databáze převedená na typ, který se dá slíbit.
 *
 * Řádek `DB::table(…)->get()` je `object` s vlastnostmi typu `mixed` —
 * přetypovat `mixed` nejde a `(int) $row->id` je tvrzení, které nikdo
 * neověřil. Tady se ověří: co číslo není, je nula, a co řetězec není, je
 * prázdno. Stejné jako `StringKeys`, jen pro hodnoty místo klíčů.
 */
final class Scalars
{
    public static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    public static function string(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    public static function stringOrNull(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }
}
