<?php

declare(strict_types=1);

namespace App\Legacy\Verify;

/**
 * Výsledek kontroly po převodu jako tabulka pro čtení.
 */
final class MeasurementsTable
{
    public const array HEADERS = ['kde', 'co', 'očekáváno', 'naměřeno', 'rozdíl', 'stav'];

    /**
     * @param  list<Measurement>  $measurements
     * @return list<list<string>>
     */
    public static function rows(array $measurements): array
    {
        return array_map(static fn (Measurement $measurement): array => [
            $measurement->subject,
            $measurement->code,
            self::number($measurement->expected, $measurement->code),
            self::number($measurement->measured, $measurement->code),
            self::number($measurement->difference(), $measurement->code),
            $measurement->matches() ? ($measurement->measured() ? 'sedí' : 'neměřeno') : 'NESEDÍ',
        ], $measurements);
    }

    private static function number(?float $value, string $code): string
    {
        return $value === null ? '—' : number_format($value, $code === 'money' ? 2 : 0, ',', ' ');
    }
}
