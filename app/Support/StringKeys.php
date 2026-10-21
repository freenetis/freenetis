<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pole s klíči, jaké pošle klient — i čísla — převedené na mapu.
 *
 * Parametry dotazu, uložené pohledy i řádky z databáze chodí jako
 * `array<array-key, mixed>`. Tvrzení „klíče jsou řetězce" se tím nedá
 * ověřit, dokud je někdo takové neudělá; tohle je to jedno místo.
 */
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
