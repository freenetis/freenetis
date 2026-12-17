<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * A date with zero for the year, month or day.
 *
 * `0000-00-00` is the usual legacy convention for "no date", which
 * Postgres does not know. The legacy installation runs with an empty
 * `sql_mode`, so MySQL also took `2011-05-00` and `2011-00-00`, which
 * Postgres rejects just the same. Where the target allows NULL it
 * becomes NULL by itself; where not, it stops the conversion.
 */
final class ZeroDateCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if (! $pair->legacy->isDateLike()) {
                continue;
            }

            $text = "CAST(`{$pair->name()}` AS CHAR)";
            $where = "SUBSTRING({$text}, 1, 4) = '0000' OR SUBSTRING({$text}, 6, 2) = '00' OR SUBSTRING({$text}, 9, 2) = '00'";
            $count = Sample::count($map, "SELECT COUNT(*) AS n FROM `{$pair->table}` WHERE {$where}");

            if ($count === 0) {
                continue;
            }

            $nullable = $pair->target->nullable;

            yield new Finding(
                'value.zero_date',
                $nullable ? Severity::Info : Severity::Blocker,
                $nullable
                    ? 'Datum s nulovým rokem, měsícem nebo dnem se převede na NULL.'
                    : 'Datum s nulovým rokem, měsícem nebo dnem ve sloupci, který v cíli NULL nepřipouští.',
                $pair->table,
                $pair->name(),
                $count,
                Sample::ids($map, $pair->table, $where),
                rows: new Rows($where),
            );
        }
    }
}
