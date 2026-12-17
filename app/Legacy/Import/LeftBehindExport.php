<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Schema\SchemaMap;
use RuntimeException;

/**
 * Exports the tables that are not converted (dropped modules, local
 * extensions) to CSV, a file per table with column names in the first
 * row. They hold members' data; where they go is the admin's call.
 */
final readonly class LeftBehindExport
{
    public function __construct(
        private SchemaMap $map,
        private LegacyReader $reader,
    ) {}

    /**
     * @param  list<string>  $tables
     * @return array<string, int> table => exported rows
     */
    public function export(array $tables, string $directory): array
    {
        if (! is_dir($directory) && ! mkdir($directory, 0o750, true) && ! is_dir($directory)) {
            throw new RuntimeException("Adresář {$directory} nejde založit.");
        }

        $exported = [];

        foreach ($tables as $table) {
            $exported[$table] = $this->table($table, "{$directory}/{$table}.csv");
        }

        return $exported;
    }

    private function table(string $table, string $path): int
    {
        $file = fopen($path, 'wb');

        if ($file === false) {
            throw new RuntimeException("Soubor {$path} nejde zapsat.");
        }

        fputcsv($file, array_keys($this->map->legacy->columns($table)), escape: '');
        $rows = 0;

        foreach ($this->reader->rows($table, null, []) as $row) {
            fputcsv($file, array_map(static fn (mixed $value): string => is_scalar($value) ? (string) $value : '', $row), escape: '');
            $rows++;
        }

        fclose($file);

        return $rows;
    }
}
