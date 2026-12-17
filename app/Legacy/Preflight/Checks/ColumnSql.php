<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;

/**
 * A finding over one column that a query can count: how many rows meet
 * the condition, and a few of their ids.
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
     * An empty string becomes NULL if the target column allows it; otherwise
     * it blocks, and the admin must say what belongs there.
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
