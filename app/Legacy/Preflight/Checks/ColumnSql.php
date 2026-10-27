<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;

/**
 * Nález nad jedním sloupcem, který stačí spočítat dotazem: kolik řádků
 * splňuje podmínku, a pár jejich id.
 */
final class ColumnSql
{
    public static function finding(
        SchemaMap $map,
        ColumnPair $pair,
        string $where,
        string $code,
        Severity $severity,
        string $message,
    ): ?Finding {
        $count = Sample::count($map, "SELECT COUNT(*) AS n FROM `{$pair->table}` WHERE {$where}");

        return $count === 0 ? null : new Finding(
            $code,
            $severity,
            $message,
            $pair->table,
            $pair->name(),
            $count,
            Sample::ids($map, $pair->table, $where),
        );
    }

    public static function column(ColumnPair $pair): string
    {
        return "`{$pair->name()}`";
    }
}
