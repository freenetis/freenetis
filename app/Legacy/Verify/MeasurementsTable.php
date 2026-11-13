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

    /**
     * Co se neměřilo a proč — jednou větou za každý důvod. Do tabulky se
     * to nevejde a při odchylce se tiskne jen to, co nesedí, takže by to
     * jinak zmizelo právě v běhu, kde na tom záleží.
     *
     * @param  list<Measurement>  $measurements
     * @return list<string>
     */
    public static function skipped(array $measurements): array
    {
        $reasons = [];

        foreach ($measurements as $measurement) {
            if (! $measurement->measured()) {
                $reasons[$measurement->note ?? 'bez důvodu'][] = $measurement->subject;
            }
        }

        $lines = [];

        foreach ($reasons as $reason => $subjects) {
            $lines[] = sprintf('Neměřeno (%d): %s — %s.', count($subjects), implode(', ', array_slice($subjects, 0, 5)).(count($subjects) > 5 ? ', …' : ''), $reason);
        }

        return $lines;
    }

    private static function number(?float $value, string $code): string
    {
        return $value === null ? '—' : number_format($value, $code === 'money' ? 2 : 0, ',', ' ');
    }
}
