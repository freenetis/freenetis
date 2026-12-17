<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use Illuminate\Process\Factory as Process;

/**
 * The `custom` format, not plain SQL: `pg_restore` restores it without `psql` and supports `--clean --if-exists`.
 * The password goes through the environment, not an argument: arguments show in the process list.
 */
final readonly class DatabaseDump
{
    public function __construct(
        private Process $process,
        private DatabaseTarget $target,
    ) {}

    public function writeTo(string $path): void
    {
        $this->run('pg_dump', ['--format=custom', '--no-owner', '--no-privileges', '--file='.$path]);
    }

    public function readFrom(string $path): void
    {
        $this->run('pg_restore', ['--clean', '--if-exists', '--no-owner', '--no-privileges', $path]);
    }

    /** @param list<string> $arguments */
    private function run(string $tool, array $arguments): void
    {
        $result = $this->process->newPendingProcess()
            ->env(['PGPASSWORD' => $this->target->password])
            ->timeout(3600)
            ->run([
                $tool,
                '--host='.$this->target->host,
                '--port='.$this->target->port,
                '--username='.$this->target->username,
                '--dbname='.$this->target->database,
                ...$arguments,
            ]);

        if (! $result->successful()) {
            throw new UnreadableArchive(trim($tool.' selhal: '.$result->errorOutput()));
        }
    }
}
