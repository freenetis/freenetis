<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Preflight\Rows;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Support\Facades\DB;

/**
 * Doplní sloupec, který se při nahrání tabulky nechal prázdný, protože
 * odkazuje na tabulku nahranou až po ní (`ImportPlan`). Rozhodnutí
 * a převody nálezů nad tímto sloupcem platí stejně jako při nahrání;
 * smazané řádky v cíli nejsou, takže je doplnění mine.
 */
final readonly class DeferredFill
{
    public function __construct(
        private SchemaMap $map,
        private LegacyReader $reader,
        private ValueConverter $converter,
    ) {}

    /** @param  list<Fate>  $fates  osudy řádků tabulky */
    public function run(string $table, string $column, array $fates): StepResult
    {
        $started = microtime(true);
        $pair = $this->pair($table, $column);
        $fates = array_values(array_filter($fates, static fn (Fate $fate): bool => in_array($column, $fate->columns(), true)));

        DB::statement('DROP TABLE IF EXISTS legacy_fill');
        DB::statement('CREATE TEMPORARY TABLE legacy_fill (id bigint PRIMARY KEY, value text) ON COMMIT DROP');
        $writer = new CopyWriter('legacy_fill', ['id', 'value']);
        $read = 0;
        $changes = [];

        foreach ($this->reader->rows($table, ['id', $column], array_map(static fn (Fate $fate): Rows => $fate->rows, $fates)) as $row) {
            $read++;
            $hit = RowFates::hit($fates, $row);
            RowFates::count($hit, $changes);
            $value = $this->converter->convert($pair, RowFates::apply($hit, $row, [$column => $pair])[$column] ?? null, $row);

            if ($value !== null) {
                $writer->write([(string) $this->converter->convert($this->pair($table, 'id'), $row['id'], $row), $value]);
            }
        }

        $writer->finish();
        $updated = DB::update("UPDATE \"{$table}\" t SET \"{$column}\" = CAST(f.value AS {$pair->target->type}) FROM legacy_fill f WHERE t.\"id\" = f.id");

        return new StepResult("{$table}.{$column}", $read, $updated, $changes, microtime(true) - $started);
    }

    private function pair(string $table, string $column): ColumnPair
    {
        foreach ($this->map->columns($table) as $pair) {
            if ($pair->name() === $column) {
                return $pair;
            }
        }

        throw new ImportFailure("{$table}.{$column}: sloupec k doplnění v cíli není.");
    }
}
