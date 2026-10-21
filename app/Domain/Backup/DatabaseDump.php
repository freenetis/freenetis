<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use Illuminate\Process\Factory as Process;

/**
 * Výpis a nasazení databáze přes nástroje Postgresu.
 *
 * Formát `custom`, ne čisté SQL: `pg_restore` z něj umí obnovit bez
 * `psql` a zvládne `--clean --if-exists`, takže obnova nestojí na tom,
 * že se dump podaří proklepat příkaz po příkazu.
 *
 * Heslo jde **proměnnou prostředí**, ne argumentem — argumenty vidí
 * každý, kdo se podívá na seznam procesů.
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
