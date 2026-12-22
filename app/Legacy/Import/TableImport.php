<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Files\FileManifest;
use App\Legacy\Files\FilesRow;
use App\Legacy\Preflight\Rows;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;
use App\Legacy\Schema\SplitMembers;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Loads one table: legacy columns the target lacks are dropped, columns
 * the legacy database lacks get the target's default or what
 * `SplitMembers` works out, and for `files` the path becomes a key in the
 * new store (`FilesRow`).
 */
final readonly class TableImport
{
    public function __construct(
        private SchemaMap $map,
        private LegacyReader $reader,
        private ValueConverter $converter,
    ) {}

    /**
     * @param  list<Fate>  $fates  of the legacy rows, whose columns they name
     * @param  list<string>  $deferred  target columns loaded empty and filled later
     */
    public function run(string $table, array $fates, array $deferred): StepResult
    {
        $started = microtime(true);
        $pairs = $this->map->columns($table);
        $legacy = [];

        foreach ($pairs as $pair) {
            $legacy[$pair->name()] = $pair;
        }

        $fates = $this->concerning($table, $fates, $deferred);
        $derived = SplitMembers::derivedColumns($table);
        $operator = $derived === [] ? 0 : OperatorStep::id();
        $writer = new CopyWriter($table, [...array_map(static fn (ColumnPair $pair): string => $pair->target->name, $pairs), ...$derived]);
        $files = $table === 'files' ? new FilesRow(FileManifest::load(Config::string('freenetis.legacy_files_manifest'))) : null;
        $read = 0;
        $changes = [];

        foreach ($this->reader->rows($table, null, array_map(static fn (Fate $fate): Rows => $fate->rows, $fates)) as $row) {
            $read++;
            $hit = RowFates::hit($fates, $row);
            RowFates::count($hit, $changes);

            if (! RowFates::deletes($hit)) {
                $row = RowFates::apply($hit, $files?->rewrite($row, RowFates::keepsRecord($hit)) ?? $row, $legacy);
                $writer->write([
                    ...$this->values($pairs, $row, $deferred, RowFates::keepsAxes($hit)),
                    ...array_map(static fn (string $column): ?string => self::text(SplitMembers::derive($table, $column, $row, $operator)), $derived),
                ]);
            }
        }

        $written = $writer->finish();
        $this->resetSequence($table);

        return new StepResult($table, $read, $written, $changes, microtime(true) - $started);
    }

    /**
     * The fates to carry out here: what concerns only deferred columns is left to their fill, and what concerns
     * only columns that went to another table is left to that one.
     *
     * @param  list<Fate>  $fates
     * @param  list<string>  $deferred
     * @return list<Fate>
     */
    private function concerning(string $table, array $fates, array $deferred): array
    {
        $here = [];
        $later = [];

        foreach ($this->map->columns($table) as $pair) {
            in_array($pair->target->name, $deferred, true) ? $later[] = $pair->name() : $here[] = $pair->name();
        }

        $elsewhere = [];

        foreach (array_diff($this->map->targets($this->map->source($table)), [$table]) as $other) {
            foreach ($this->map->columns($other) as $pair) {
                $elsewhere[] = $pair->name();
            }
        }

        $left = array_diff([...$later, ...$elsewhere], $here);

        return array_values(array_filter($fates, static fn (Fate $fate): bool => $fate->deletes() || array_diff($fate->columns(), $left) !== []));
    }

    private static function text(?int $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    /**
     * @param  list<ColumnPair>  $pairs
     * @param  array<string, mixed>  $row
     * @param  list<string>  $deferred
     * @param  list<string>  $keepAxes  legacy columns whose axes are not swapped
     * @return list<?string>
     */
    private function values(array $pairs, array $row, array $deferred, array $keepAxes): array
    {
        $values = [];

        foreach ($pairs as $pair) {
            $name = $pair->name();
            $values[] = in_array($pair->target->name, $deferred, true)
                ? null
                : $this->converter->convert($pair, $row[$name] ?? null, $row, ! in_array($name, $keepAxes, true));
        }

        return $values;
    }

    /** The sequence must continue after the converted ids, or the first new record would hit an existing one. */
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
