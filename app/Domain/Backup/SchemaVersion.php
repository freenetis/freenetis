<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use Illuminate\Database\ConnectionInterface;

/**
 * The last migration run and how many there are; a restore accepts or refuses an archive by it, because data loaded
 * into another schema fail late, by something missing. The application's version (`/version`) is a different thing.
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
