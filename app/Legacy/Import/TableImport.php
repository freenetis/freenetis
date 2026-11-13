<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Files\FileManifest;
use App\Legacy\Files\FilesRow;
use App\Legacy\Preflight\Rows;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Jedna tabulka ze staré databáze do cíle: přečte řádky s příznaky nálezů,
 * provede rozhodnutí a deterministické převody, převede hodnoty na cílové
 * typy a zapíše je. Sloupce, které cíl nemá, odpadnou; sloupce, které stará
 * databáze nemá, dostanou výchozí hodnotu cíle. U `files` se cesta mění na
 * klíč v novém úložišti (`FilesRow`).
 */
final readonly class TableImport
{
    public function __construct(
        private SchemaMap $map,
        private LegacyReader $reader,
        private ValueConverter $converter,
    ) {}

    /**
     * @param  list<Fate>  $fates
     * @param  list<string>  $deferred  sloupce, které se nahrají prázdné a doplní později
     */
    public function run(string $table, array $fates, array $deferred): StepResult
    {
        $started = microtime(true);
        $pairs = [];

        foreach ($this->map->columns($table) as $pair) {
            $pairs[$pair->name()] = $pair;
        }

        // Co se týká jen odloženého sloupce, provede až jeho doplnění.
        $fates = array_values(array_filter($fates, static fn (Fate $fate): bool => $fate->deletes() || array_diff($fate->columns(), $deferred) !== []));
        $writer = new CopyWriter($table, array_keys($pairs));
        $files = $table === 'files' ? new FilesRow(FileManifest::load(Config::string('freenetis.legacy_files_manifest'))) : null;
        $read = 0;
        $changes = [];

        foreach ($this->reader->rows($table, null, array_map(static fn (Fate $fate): Rows => $fate->rows, $fates)) as $row) {
            $read++;
            $hit = RowFates::hit($fates, $row);
            RowFates::count($hit, $changes);

            if (! RowFates::deletes($hit)) {
                $row = RowFates::apply($hit, $files?->rewrite($row, RowFates::keepsRecord($hit)) ?? $row, $pairs);
                $writer->write($this->values($pairs, $row, $deferred, RowFates::keepsAxes($hit)));
            }
        }

        $written = $writer->finish();
        $this->resetSequence($table);

        return new StepResult($table, $read, $written, $changes, microtime(true) - $started);
    }

    /**
     * @param  array<string, ColumnPair>  $pairs
     * @param  array<string, mixed>  $row
     * @param  list<string>  $deferred
     * @param  list<string>  $keepAxes  sloupce, u kterých se osy neprohazují
     * @return list<?string>
     */
    private function values(array $pairs, array $row, array $deferred, array $keepAxes): array
    {
        $values = [];

        foreach ($pairs as $name => $pair) {
            $values[] = in_array($name, $deferred, true)
                ? null
                : $this->converter->convert($pair, $row[$name] ?? null, $row, ! in_array($name, $keepAxes, true));
        }

        return $values;
    }

    /** Další id z posloupnosti musí navázat na převedená, jinak by první nový záznam narazil na existující. */
    private function resetSequence(string $table): void
    {
        if (! in_array($this->map->target->column($table, 'id')?->typeName, ['int2', 'int4', 'int8'], true)) {
            return;
        }

        DB::select(
            "SELECT setval(pg_get_serial_sequence(?, 'id'), COALESCE(MAX(\"id\"), 1), MAX(\"id\") IS NOT NULL) FROM \"{$table}\"",
            ['"'.$table.'"'],
        );
    }
}
