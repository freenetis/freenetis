<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;

/**
 * Čísla, která se do cílového typu nevejdou nebo v něm změní hodnotu.
 *
 * - `tinyint` → `boolean` dostaly jen sloupce s 0/1 (preflight 2026-10-03);
 *   jiná hodnota znamená, že se data od té doby změnila.
 * - `double` → `numeric` se zaokrouhlí na haléře (N1): deterministicky,
 *   ale mění to hodnotu, takže to jde do protokolu.
 * - `double` → `bigint`/`text` (čísla faktur, symboly, N11) musí být celé.
 * - menší celočíselný typ musí hodnotu unést.
 */
final class NumberCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            $finding = $this->check($map, $pair);

            if ($finding instanceof Finding) {
                yield $finding;
            }
        }
    }

    private function check(SchemaMap $map, ColumnPair $pair): ?Finding
    {
        $column = ColumnSql::column($pair);
        $legacy = $pair->legacy->dataType;
        $target = $pair->target;
        $floating = in_array($legacy, ['double', 'float', 'decimal'], true);

        return match (true) {
            $target->typeName === 'bool' => ColumnSql::finding($map, $pair, "{$column} NOT IN (0, 1)", 'value.not_boolean', Severity::Blocker, 'Hodnota jiná než 0/1 ve sloupci, který je v cíli ano/ne.'),
            $target->typeName === 'numeric' && $floating && $target->scale() !== null => $this->overflow($map, $pair) ?? $this->rounding($map, $pair),
            in_array($target->typeName, ['int8', 'text'], true) && $floating => ColumnSql::finding($map, $pair, "{$column} <> FLOOR({$column})", 'value.not_whole', Severity::Blocker, 'Neceločíselná hodnota ve sloupci, který je v cíli celé číslo nebo symbol.'),
            $target->integerMaximum() !== null => $this->range($map, $pair, $target->integerMaximum()),
            default => null,
        };
    }

    /**
     * Číslo, které se do `numeric(p,s)` nevejde.
     *
     * `double` unese řádově víc než `numeric(14,2)`, a `COPY` takovou
     * hodnotu odmítne uprostřed importu („numeric field overflow"), takže
     * se musí poznat předem — týká se to i `accounts.balance`
     * a `transfers.amount`.
     */
    private function overflow(SchemaMap $map, ColumnPair $pair): ?Finding
    {
        $precision = $pair->target->precision();
        $scale = $pair->target->scale();

        if ($precision === null || $scale === null) {
            return null;
        }

        $limit = 10 ** ($precision - $scale);

        return ColumnSql::finding(
            $map,
            $pair,
            'ABS('.ColumnSql::column($pair).") >= {$limit}",
            'value.out_of_range',
            Severity::Blocker,
            "Číslo se do {$pair->target->type} nevejde.",
        );
    }

    private function rounding(SchemaMap $map, ColumnPair $pair): ?Finding
    {
        $column = ColumnSql::column($pair);
        $scale = (int) $pair->target->scale();
        // `float` nese jen ~7 platných číslic: bez zaokrouhlení na jeho
        // přesnost by i 0.1 vypadalo jako „víc desetinných míst".
        $precision = $pair->legacy->dataType === 'float' ? 6 : 9;

        return ColumnSql::finding(
            $map,
            $pair,
            "ROUND({$column}, {$scale}) <> ROUND({$column}, {$precision})",
            'value.rounded',
            Severity::Info,
            "Hodnota má víc než {$scale} desetinných míst — zaokrouhlí se a zapíše do protokolu (N1).",
        );
    }

    private function range(SchemaMap $map, ColumnPair $pair, int $maximum): ?Finding
    {
        $column = ColumnSql::column($pair);
        $minimum = -$maximum - 1;

        return ColumnSql::finding($map, $pair, "{$column} > {$maximum} OR {$column} < {$minimum}", 'value.out_of_range', Severity::Blocker, 'Číslo se do cílového typu nevejde.');
    }
}
