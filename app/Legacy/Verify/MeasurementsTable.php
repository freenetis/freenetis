<?php

declare(strict_types=1);

namespace App\Legacy\Verify;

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
     * One sentence per reason something was not measured: it does not fit
     * the table, and on a mismatch only the differing rows are printed, so
     * it would vanish in the very run where it matters.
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
