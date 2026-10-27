<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * NULL ve sloupci, který cíl vyžaduje. Nejednoznačné — nedá se uhodnout,
 * co tam mělo být —, takže převod zastaví, dokud o tom nerozhodne
 * `resolutions` (smazat řádky, nebo doplnit hodnotu).
 */
final class RequiredNullCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if ($pair->target->nullable || ! $pair->legacy->nullable) {
                continue;
            }

            $where = "`{$pair->name()}` IS NULL";
            $count = Sample::count($map, "SELECT COUNT(*) AS n FROM `{$pair->table}` WHERE {$where}");

            if ($count > 0) {
                yield new Finding(
                    'value.required_null',
                    Severity::Blocker,
                    'NULL ve sloupci, který cíl vyžaduje.',
                    $pair->table,
                    $pair->name(),
                    $count,
                    Sample::ids($map, $pair->table, $where),
                    rows: new Rows($where),
                );
            }
        }
    }
}
