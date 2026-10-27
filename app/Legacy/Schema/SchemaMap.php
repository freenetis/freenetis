<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/**
 * Co ze staré databáze kam patří. Tabulky ani sloupce se nepřejmenovávají
 * (5.8, O2), takže párování jde podle jména: tabulka, která v cíli není,
 * se nepřenáší (zrušený modul, místní rozšíření); sloupec, který ve staré
 * databázi není, je nový (`deleted_at`, doplněné `id`).
 */
final readonly class SchemaMap
{
    public function __construct(
        public LegacySchema $legacy,
        public TargetSchema $target,
    ) {}

    /**
     * Tabulky nové aplikace, které se jmenují stejně jako tabulka staré
     * verze, ale nesou něco jiného: `sessions` Kohany nejsou sezení Laravelu.
     */
    public const array FRAMEWORK = ['sessions'];

    /** @return list<string> Tabulky, které se přenášejí. */
    public function convertedTables(): array
    {
        return array_values(array_diff(array_intersect($this->legacy->tables(), $this->target->tables()), self::FRAMEWORK));
    }

    /** @return list<string> Tabulky staré databáze, pro které cíl místo nemá. */
    public function leftBehind(): array
    {
        return array_values(array_diff($this->legacy->tables(), $this->convertedTables()));
    }

    /** @return list<ColumnPair> */
    public function columns(string $table): array
    {
        $target = $this->target->columns($table);
        $pairs = [];

        foreach ($this->legacy->columns($table) as $name => $column) {
            if (isset($target[$name])) {
                $pairs[] = new ColumnPair($table, $column, $target[$name]);
            }
        }

        return $pairs;
    }

    /** @return list<ColumnPair> Sloupce všech přenášených tabulek. */
    public function allColumns(): array
    {
        $pairs = [];

        foreach ($this->convertedTables() as $table) {
            array_push($pairs, ...$this->columns($table));
        }

        return $pairs;
    }
}
