<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Schema\SchemaMap;

/**
 * Pár identifikátorů řádků, které nález postihuje — aby šly dohledat.
 * Nikdy obsah: report se čte a přeposílá.
 */
final class Sample
{
    public const int SIZE = 5;

    /**
     * @param  list<string>  $bindings
     * @return list<int|string>
     */
    public static function ids(SchemaMap $map, string $table, string $where, array $bindings = []): array
    {
        if (! $map->legacy->hasId($table)) {
            return [];
        }

        return self::column($map->legacy->connection()->select(
            "SELECT `id` AS v FROM `{$table}` WHERE {$where} ORDER BY `id` LIMIT ".self::SIZE,
            $bindings,
        ));
    }

    /**
     * @param  array<mixed>  $rows
     * @return list<int|string>
     */
    public static function column(array $rows): array
    {
        $values = [];

        foreach ($rows as $row) {
            $value = is_object($row) ? ($row->v ?? null) : null;

            if (is_int($value) || is_string($value)) {
                $values[] = $value;
            }
        }

        return $values;
    }

    public static function count(SchemaMap $map, string $sql): int
    {
        $row = $map->legacy->connection()->selectOne($sql);
        $value = is_object($row) ? ($row->n ?? null) : null;

        return is_numeric($value) ? (int) $value : 0;
    }
}
