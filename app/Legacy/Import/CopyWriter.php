<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use Illuminate\Support\Facades\DB;
use Pdo\Pgsql;

/**
 * Řádky do cílové tabulky přes `COPY … FROM STDIN` po dávkách. O řád
 * rychlejší než `INSERT` — okno přepnutí má mít do hodiny (5.8) a jen
 * `email_queues` má 3,7 milionu řádků.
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

    /** @param  list<?string>  $values  v pořadí sloupců; null je NULL */
    public function write(array $values): void
    {
        $this->lines[] = implode("\t", array_map($this->escape(...), $values));

        if (count($this->lines) >= self::BATCH) {
            $this->flush();
        }
    }

    /** @return int kolik řádků se zapsalo */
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
        // `COPY … NULL AS E'…'` — značka NULL jde do řetězce s escapováním.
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
