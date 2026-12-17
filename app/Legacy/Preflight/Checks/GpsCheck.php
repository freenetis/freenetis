<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Coordinates that become PostGIS `geometry(…, 4326)`. Legacy stores
 * `POINT(latitude, longitude)`, PostGIS wants (longitude, latitude), so
 * the conversion swaps the axes. No point may therefore be swapped
 * already: it would end up elsewhere.
 *
 * Deterministically NULL: an empty string, `POINT(0 0)` and coordinates
 * in S-JTSK instead of WGS 84 (X > 90 or Y > 180; converting back from
 * Křovák is possible but not decided).
 */
final class GpsCheck implements Check
{
    /**
     * Rules over one column: code, severity, condition (`:c` is the column,
     * `:valid` a valid geometry) and message.
     */
    private const array RULES = [
        ['gps.empty', Severity::Info, ':c IS NOT NULL AND AsText(:c) IS NULL', 'Prázdná nebo neplatná geometrie se převede na NULL.'],
        ['gps.zero_point', Severity::Info, ":valid AND GeometryType(:c) = 'POINT' AND X(:c) = 0 AND Y(:c) = 0", 'POINT(0 0) není poloha — převede se na NULL.'],
        ['gps.not_wgs84', Severity::Warning, ":valid AND GeometryType(:c) = 'POINT' AND (ABS(X(:c)) > 90 OR ABS(Y(:c)) > 180)", 'Souřadnice v S-JTSK místo WGS 84 — převede se na NULL (zpětný převod z Křováka by šel, nerozhodnuto).'],
        ['gps.swapped', Severity::Blocker, ":valid AND GeometryType(:c) = 'POINT' AND X(:c) BETWEEN 12 AND 19 AND Y(:c) BETWEEN 48 AND 51.2", 'Bod má osy už prohozené (délka, šířka) — převod je prohazuje, takže by skončil jinde.'],
        ['gps.shape', Severity::Info, ":valid AND GeometryType(:c) <> 'POINT'", 'Čára nebo plocha — převod prohodí osy u každého vrcholu stejně jako u bodů.'],
    ];

    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if ($pair->target->typeName !== 'geometry') {
                continue;
            }

            $column = ColumnSql::column($pair);
            $valid = "{$column} IS NOT NULL AND AsText({$column}) IS NOT NULL";

            foreach (self::RULES as [$code, $severity, $condition, $message]) {
                $where = str_replace([':valid', ':c'], [$valid, $column], $condition);
                $finding = ColumnSql::finding($map, $pair, $where, $code, $severity, $message);

                if ($finding instanceof Finding) {
                    yield $finding;
                }
            }
        }
    }
}
