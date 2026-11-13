<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Datum s nulou místo roku, měsíce nebo dne.
 *
 * `0000-00-00` je ve staré verzi běžná konvence pro „žádné datum" a
 * Postgres ho nezná (5.8). Stará instalace běží s prázdným `sql_mode`,
 * takže MySQL vzala i `2011-05-00` a `2011-00-00` — Postgres je odmítne
 * stejně. Kde cíl NULL připouští, převede se na NULL sám; kde ne, převod
 * zastaví.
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
