<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use Illuminate\Database\ConnectionInterface;

/**
 * Verze schématu: poslední provedená migrace a jejich počet.
 *
 * Obnova podle ní archiv přijme, nebo odmítne — stejně jako
 * `check-upgrade-path` u převodu (5.8). Nasadit data do schématu, které
 * je jinde, nedopadne chybou hned, ale až v tom, že něco chybí.
 *
 * Verze aplikace (`/version`) je něco jiného a přijde s F2.7.
 */
final readonly class SchemaVersion
{
    public function __construct(private ConnectionInterface $connection) {}

    public function last(): string
    {
        $migration = $this->connection->table('migrations')
            ->orderByDesc('batch')
            ->orderByDesc('id')
            ->value('migration');

        return is_string($migration) ? $migration : '';
    }

    public function count(): int
    {
        return $this->connection->table('migrations')->count();
    }
}
