<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

/** Nálezy jako tabulka do konzole — preflight i průvodce je vypisují stejně. */
final class FindingsTable
{
    public const array HEADERS = ['závažnost', 'nález', 'kde', 'řádků', 'popis', 'ukázka id', 'rozhodnutí'];

    /**
     * @param  list<Finding>  $findings
     * @return list<list<string>>
     */
    public static function rows(array $findings): array
    {
        return array_map(static fn (Finding $finding): array => [
            $finding->severity->label(),
            $finding->code,
            $finding->place(),
            number_format($finding->count, 0, ',', ' '),
            $finding->message,
            implode(', ', $finding->sample),
            $finding->resolution ?? '',
        ], $findings);
    }
}
