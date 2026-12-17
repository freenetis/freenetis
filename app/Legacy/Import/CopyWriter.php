<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use Illuminate\Support\Facades\DB;
use Pdo\Pgsql;

/**
 * Writes rows by `COPY … FROM STDIN` in batches, an order of magnitude
 * faster than `INSERT`: the switch-over window should stay under an hour
 * and `email_queues` alone has 3.7 million rows.
 */
final class CopyWriter
{
    private const int BATCH = 2000;

    /** @var list<string> */
    private array $lines = [];

    private int $written = 0;

    /** @param  list<string>  $columns */
    public function __construct(
        private readonly string $table,
        private readonly array $columns,
    ) {}

    /** @param  list<?string>  $values  in column order; null is NULL */
    public function write(array $values): void
    {
        $this->lines[] = implode("\t", array_map($this->escape(...), $values));

        if (count($this->lines) >= self::BATCH) {
            $this->flush();
        }
    }

    /** @return int how many rows were written */
    public function finish(): int
    {
        $this->flush();

        return $this->written;
    }

    private function flush(): void
    {
        if ($this->lines === []) {
            return;
        }

        $pdo = DB::connection()->getPdo();

        if (! $pdo instanceof Pgsql) {
            throw new ImportFailure('Cílová databáze není PostgreSQL.');
        }

        $fields = implode(', ', array_map(static fn (string $column): string => '"'.$column.'"', $this->columns));
        // `COPY … NULL AS E'…'`: the NULL marker goes into an escaped string.
        $pdo->copyFromArray('"'.$this->table.'"', $this->lines, "\t", '\\\\N', $fields);

        $this->written += count($this->lines);
        $this->lines = [];
    }

    private function escape(?string $value): string
    {
        return $value === null
            ? '\\N'
            : str_replace(['\\', "\t", "\n", "\r"], ['\\\\', '\\t', '\\n', '\\r'], $value);
    }
}
