<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Zoneless times that become `timestamptz` as Prague time.
 *
 * On the return to winter time (last Sunday of October) the hour
 * 02:00–02:59 occurs twice; the decision is the first occurrence (summer
 * time). On the switch to summer time (last Sunday of March) it does not
 * exist at all; that is undecided, so it stops the conversion.
 *
 * `DATETIME` only: a `TIMESTAMP` is an instant stored and read in UTC
 * (connection `legacy`), has no local hour and would show as hundreds of
 * times "in an hour that does not exist".
 */
final class DaylightSavingCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if ($pair->target->typeName !== 'timestamptz' || $pair->legacy->dataType !== 'datetime') {
                continue;
            }

            $column = ColumnSql::column($pair);
            $lastSunday = "DAYOFWEEK({$column}) = 1 AND DAY({$column}) >= 25 AND HOUR({$column}) = 2";

            $ambiguous = ColumnSql::finding($map, $pair, "MONTH({$column}) = 10 AND {$lastSunday}", 'time.ambiguous', Severity::Info, 'Čas v hodině, která při návratu na zimní čas existuje dvakrát — bere se první výskyt (letní čas).');
            $missing = ColumnSql::finding($map, $pair, "MONTH({$column}) = 3 AND {$lastSunday}", 'time.nonexistent', Severity::Blocker, 'Čas v hodině, která při přechodu na letní čas neexistuje.');

            yield from array_filter([$ambiguous, $missing], static fn (?Finding $finding): bool => $finding instanceof Finding);
        }
    }
}
