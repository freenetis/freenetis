<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\EscapedText;
use App\Legacy\Schema\SchemaMap;

/**
 * Duplicates against the target's unique keys that the legacy database
 * did not enforce: 10 IP addresses in `ip_addresses`, and the keys added
 * to tables without a primary key.
 *
 * Compared the way Postgres will: `citext` case-insensitively but with
 * diacritics, everything else binary. The legacy `utf8_czech_ci` would
 * merge "a" with "á" and report duplicates the target will not have.
 * NULL is not counted; a unique index does not compare it.
 *
 * Text is compared as the conversion stores it: two values the legacy
 * database tells apart may be one once their HTML entities are decoded.
 */
final class DuplicateCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        $checked = [];

        foreach ($map->convertedTables() as $table) {
            $source = $map->source($table);
            $legacyKeys = $map->legacy->uniqueKeys($source);

            foreach ($map->target->uniqueKeys($table) as $columns) {
                $key = $this->key($map, $table, array_values(array_diff($columns, SchemaMap::CONSTANT)));

                if ($key === [] || isset($checked[$question = $source.' '.implode(',', array_keys($key))])) {
                    continue;
                }

                $checked[$question] = true;

                if ($this->isDecoded($map, $table, array_keys($key))) {
                    yield from $this->checkDecoded($map, $table, array_keys($key));
                } elseif (! in_array(array_keys($key), $legacyKeys, true)) {
                    // The id or a legacy key among the columns tells the rows apart by itself.
                    yield from $this->check($map, $table, array_keys($key), array_values($key));
                }
            }
        }
    }

    /**
     * @param  list<string>  $columns  columns of the converted table
     * @return array<string, string> legacy column => expression to compare by (`:t` is the table qualifier); empty when the legacy table lacks part of the key
     */
    private function key(SchemaMap $map, string $table, array $columns): array
    {
        $key = [];

        foreach ($columns as $column) {
            $pair = $map->pair($table, $column);

            if (! $pair instanceof ColumnPair) {
                return [];
            }

            $key[$pair->name()] = $pair->target->typeName === 'citext'
                ? "CONVERT(LOWER(:t`{$pair->name()}`) USING utf8) COLLATE utf8_bin"
                : "BINARY :t`{$pair->name()}`";
        }

        return $key;
    }

    /**
     * @param  list<string>  $key
     * @param  list<string>  $expressions
     * @return iterable<Finding>
     */
    private function check(SchemaMap $map, string $table, array $key, array $expressions): iterable
    {
        $source = $map->source($table);
        $notNull = implode(' AND ', array_map(static fn (string $column): string => "`{$column}` IS NOT NULL", $key));
        $condition = $map->condition($table);
        $counted = $condition === null ? $notNull : "{$notNull} AND {$condition}";
        $groupBy = str_replace(':t', '', implode(', ', $expressions));
        $id = $map->legacy->hasId($source) ? 'MIN(`id`)' : 'NULL';
        $groups = "SELECT {$id} AS v, COUNT(*) AS c FROM `{$source}` WHERE {$counted} GROUP BY {$groupBy} HAVING COUNT(*) > 1";

        $count = Sample::count($map, "SELECT COALESCE(SUM(c), 0) AS n FROM ({$groups}) d");

        if ($count > 0) {
            yield new Finding(
                'unique.duplicate',
                Severity::Blocker,
                'Hodnoty, které cíl vyžaduje jedinečné, se opakují (ukázka: nejnižší id ve skupině).',
                $source,
                implode(',', $key),
                $count,
                Sample::column($map->legacy->connection()->select("SELECT v FROM ({$groups}) d ORDER BY v LIMIT ".Sample::SIZE)),
                rows: $map->legacy->hasId($source) ? new Rows($this->notFirst($map, $table, $expressions)) : null,
            );
        }
    }

    /** @param  list<string>  $key */
    private function isDecoded(SchemaMap $map, string $table, array $key): bool
    {
        $source = $map->source($table);

        if (! $map->legacy->hasId($source)) {
            return false;
        }

        foreach ($key as $column) {
            foreach (EscapedText::rows($source, $column) as [, $rows]) {
                if ($map->legacy->columns($source)[$column]->isText()
                    && $map->legacy->connection()->selectOne("SELECT 1 AS n FROM `{$source}` WHERE {$rows} AND `{$column}` COLLATE utf8_bin REGEXP ? LIMIT 1", [EscapedTextCheck::ENTITY]) !== null) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The same question asked in PHP, which decodes; the tables with such a key are small.
     *
     * @param  list<string>  $key
     * @return iterable<Finding>
     */
    private function checkDecoded(SchemaMap $map, string $table, array $key): iterable
    {
        $source = $map->source($table);
        $groups = array_filter($this->decodedGroups($map, $table, $key), static fn (array $ids): bool => count($ids) > 1);

        if ($groups === []) {
            return;
        }

        $repeated = array_merge(...array_map(static fn (array $ids): array => array_slice($ids, 1), array_values($groups)));

        yield new Finding(
            'unique.duplicate',
            Severity::Blocker,
            'Hodnoty, které cíl vyžaduje jedinečné, se po převodu HTML entit na prostý text opakují (ukázka: nejnižší id ve skupině).',
            $source,
            implode(',', $key),
            array_sum(array_map(count(...), $groups)),
            array_slice(array_map(static fn (array $ids): int|string => $ids[0], array_values($groups)), 0, Sample::SIZE),
            rows: new Rows('`id` IN ('.implode(', ', array_fill(0, count($repeated), '?')).')', array_map(strval(...), $repeated)),
        );
    }

    /**
     * @param  list<string>  $key
     * @return array<string, non-empty-list<int|string>> what the target compares => ids, the lowest first
     */
    private function decodedGroups(SchemaMap $map, string $table, array $key): array
    {
        $source = $map->source($table);
        $where = implode(' AND ', array_filter([...array_map(static fn (string $column): string => "`{$column}` IS NOT NULL", $key), $map->condition($table)]));
        $groups = [];

        foreach ($map->legacy->connection()->select("SELECT * FROM `{$source}` WHERE {$where} ORDER BY `id`") as $row) {
            $values = EscapedText::decoded($source, array_filter((array) $row, is_string(...), ARRAY_FILTER_USE_KEY));
            $compared = array_map(
                static function (string $column) use ($map, $source, $values): string {
                    $value = is_scalar($values[$column]) ? (string) $values[$column] : '';

                    return $map->targetColumn($source, $column)?->typeName === 'citext' ? mb_strtolower($value) : $value;
                },
                $key,
            );
            $id = $values['id'] ?? null;

            if (is_int($id) || is_string($id)) {
                $groups[implode("\0", $compared)][] = $id;
            }
        }

        return $groups;
    }

    /**
     * Rows that are not the first (lowest id) in a group of equal values:
     * the decision is about them, the first one stays.
     *
     * @param  list<string>  $expressions
     */
    private function notFirst(SchemaMap $map, string $table, array $expressions): string
    {
        $source = $map->source($table);
        $condition = $map->condition($table);
        $first = $map->condition($table, 'd');
        $same = implode(' AND ', array_map(
            static fn (string $expression): string => str_replace(':t', 'd.', $expression).' = '.str_replace(':t', "`{$source}`.", $expression),
            $expressions,
        ));

        return "EXISTS (SELECT 1 FROM `{$source}` d WHERE {$same} AND d.`id` < `{$source}`.`id`".($first === null ? ')' : " AND {$first}) AND {$condition}");
    }
}
