<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

use App\Legacy\Preflight\Checks\Sample;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;

/**
 * Co odejde spolu s řádky, které převod podle rozhodnutí maže.
 *
 * Smazat 32 osiřelých rozhraní znamená smazat i IP adresy na nich. Řídí
 * se tím, co o mazání říká cílové schéma — tak, jako by řádky smazala nová
 * aplikace: `ON DELETE CASCADE` řádek smaže, `SET NULL` odkaz vyprázdní;
 * obojí jen hlásí. Kde schéma mazání zakazuje (`NO ACTION`, `RESTRICT`),
 * rozhoduje správce.
 *
 * Počítá se až nad rozhodnutími, takže se mění s nimi; nový blokující nález
 * se objeví teprve po rozhodnutí, které ho způsobí.
 */
final class Cascades
{
    /** Hlubší řetěz vazeb schéma nemá; pojistka proti cyklu. */
    private const int DEPTH = 8;

    private const array DELETING = ['delete-rows', 'keep-lowest-id'];

    /**
     * @param  list<Finding>  $findings  nálezy kontrol, už s rozhodnutími
     * @return list<Finding>
     */
    public function findings(SchemaMap $map, array $findings, Resolutions $resolutions): array
    {
        $found = [];

        foreach ($findings as $finding) {
            if ($finding->table !== null && $finding->rows instanceof Rows && self::deletes($finding)) {
                $found = [...$found, ...$this->from($map, $finding->table, $finding->rows, $resolutions, 1)];
            }
        }

        return $this->merged($map, $found, $resolutions);
    }

    public static function deletes(Finding $finding): bool
    {
        return in_array($finding->resolution, self::DELETING, true) || $finding->code === 'reference.cascade_delete';
    }

    /** @return list<Finding> */
    private function from(SchemaMap $map, string $parent, Rows $deleted, Resolutions $resolutions, int $depth): array
    {
        if ($depth > self::DEPTH) {
            return [];
        }

        $found = [];

        foreach ($this->children($map, $parent) as [$child, $column, $rule]) {
            $rows = new Rows("`{$child}`.`{$column}` IN (SELECT `id` FROM `{$parent}` WHERE {$deleted->where})", $deleted->bindings);
            $finding = $this->finding($map, $child, $column, $rule, $parent, $rows);

            if (! $finding instanceof Finding) {
                continue;
            }

            $finding = $resolutions->apply($finding);
            $found[] = $finding;

            if (self::deletes($finding)) {
                $found = [...$found, ...$this->from($map, $child, $rows, $resolutions, $depth + 1)];
            }
        }

        return $found;
    }

    /** @return list<array{string, string, string}> tabulka, sloupec a pravidlo `ON DELETE` vazeb na rodiče */
    private function children(SchemaMap $map, string $parent): array
    {
        $children = [];

        foreach ($map->convertedTables() as $table) {
            foreach ($map->target->foreignKeys($table) as $key) {
                $column = $key['columns'][0];

                if ($key['foreign_table'] === $parent && $key['foreign_columns'] === ['id'] && count($key['columns']) === 1 && isset($map->legacy->columns($table)[$column])) {
                    $children[] = [$table, $column, $key['on_delete']];
                }
            }
        }

        return $children;
    }

    private function finding(SchemaMap $map, string $child, string $column, string $rule, string $parent, Rows $rows): ?Finding
    {
        $row = $map->legacy->connection()->selectOne("SELECT COUNT(*) AS n FROM `{$child}` WHERE {$rows->where}", $rows->bindings);
        $count = is_object($row) && is_numeric($row->n ?? null) ? (int) $row->n : 0;

        if ($count === 0) {
            return null;
        }

        [$code, $severity, $message] = match ($rule) {
            'cascade' => ['reference.cascade_delete', Severity::Info, "Odkazuje na řádek `{$parent}`, který převod maže — podle cílového schématu (ON DELETE CASCADE) se smaže s ním."],
            'set null' => ['reference.cascade_null', Severity::Info, "Odkazuje na řádek `{$parent}`, který převod maže — podle cílového schématu (ON DELETE SET NULL) se odkaz vyprázdní."],
            default => ['reference.cascade', Severity::Blocker, "Odkazuje na řádek `{$parent}`, který převod maže, a cílové schéma takové mazání nedovolí."],
        };

        return new Finding($code, $severity, $message, $child, $column, $count, Sample::ids($map, $child, $rows->where, $rows->bindings), rows: $rows);
    }

    /**
     * Víc mazání může dopadnout na tentýž sloupec; rozhodnutí je jedno,
     * nález také.
     *
     * @param  list<Finding>  $found
     * @return list<Finding>
     */
    private function merged(SchemaMap $map, array $found, Resolutions $resolutions): array
    {
        $groups = [];

        foreach ($found as $finding) {
            $groups[$finding->code.' '.$finding->place()][] = $finding;
        }

        return array_values(array_map(fn (array $group): Finding => count($group) === 1 ? $group[0] : $this->union($map, $group, $resolutions), $groups));
    }

    /** @param  non-empty-list<Finding>  $group */
    private function union(SchemaMap $map, array $group, Resolutions $resolutions): Finding
    {
        $first = $group[0];
        $where = implode(' OR ', array_map(static fn (Finding $finding): string => '('.($finding->rows->where ?? 'FALSE').')', $group));
        $bindings = array_merge(...array_map(static fn (Finding $finding): array => $finding->rows->bindings ?? [], $group));
        $rows = new Rows($where, $bindings);
        $row = $map->legacy->connection()->selectOne("SELECT COUNT(*) AS n FROM `{$first->table}` WHERE {$where}", $bindings);
        $count = is_object($row) && is_numeric($row->n ?? null) ? (int) $row->n : 0;

        return $resolutions->apply(new Finding($first->code, $first->severity, $first->message, $first->table, $first->column, $count, Sample::ids($map, (string) $first->table, $where, $bindings), rows: $rows));
    }
}
