<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;

/**
 * Nález nad jedním sloupcem, který stačí spočítat dotazem: kolik řádků
 * splňuje podmínku, a pár jejich id.
 */
final class ColumnSql
{
    /** @param  list<string>  $bindings */
    public static function finding(
        SchemaMap $map,
        ColumnPair $pair,
        string $where,
        string $code,
        Severity $severity,
        string $message,
        array $bindings = [],
    ): ?Finding {
        $row = $map->legacy->connection()->selectOne("SELECT COUNT(*) AS n FROM `{$pair->table}` WHERE {$where}", $bindings);
        $count = is_object($row) && is_numeric($row->n ?? null) ? (int) $row->n : 0;

        return $count === 0 ? null : new Finding(
            $code,
            $severity,
            $message,
            $pair->table,
            $pair->name(),
            $count,
            Sample::ids($map, $pair->table, $where, $bindings),
            rows: new Rows($where, $bindings),
        );
    }

    /**
     * Prázdný řetězec se převádí na NULL — pokud ho cílový sloupec unese.
     * Jinak je to blokující nález: co tam patří, musí říct správce.
     */
    public static function emptyString(SchemaMap $map, ColumnPair $pair): ?Finding
    {
        $where = self::column($pair)." = ''";

        return $pair->target->nullable
            ? self::finding($map, $pair, $where, 'value.empty_as_null', Severity::Info, 'Prázdný řetězec se převede na NULL.')
            : self::finding($map, $pair, $where, 'value.empty_required', Severity::Blocker, 'Prázdný řetězec ve sloupci, který v cíli vyžaduje hodnotu.');
    }

    public static function column(ColumnPair $pair): string
    {
        return "`{$pair->name()}`";
    }
}
