<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * `0000-00-00` je ve staré verzi běžná konvence pro „žádné datum" a
 * Postgres ho nezná (5.8). Kde cíl NULL připouští, převede se na NULL
 * sám; kde ne, převod zastaví.
 */
final class ZeroDateCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if (! $pair->legacy->isDateLike()) {
                continue;
            }

            $where = "CAST(`{$pair->name()}` AS CHAR) LIKE '0000-00-00%'";
            $count = Sample::count($map, "SELECT COUNT(*) AS n FROM `{$pair->table}` WHERE {$where}");

            if ($count === 0) {
                continue;
            }

            $nullable = $pair->target->nullable;

            yield new Finding(
                'value.zero_date',
                $nullable ? Severity::Info : Severity::Blocker,
                $nullable
                    ? 'Datum 0000-00-00 se převede na NULL.'
                    : 'Datum 0000-00-00 v sloupci, který v cíli NULL nepřipouští.',
                $pair->table,
                $pair->name(),
                $count,
                Sample::ids($map, $pair->table, $where),
                rows: new Rows($where),
            );
        }
    }
}
