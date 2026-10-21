<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Backup\BackupConfiguration;
use App\Domain\Backup\BackupOptions;
use App\Domain\Backup\CreateBackup;
use App\Domain\Backup\UnreadableArchive;
use Illuminate\Console\Command;

/**
 * `php artisan freenetis:backup`
 *
 * Server se zálohuje jako celek; tenhle příkaz je navíc — a stojí za to
 * kvůli vedlejšímu užitku: **dá se s ním nacvičit obnova** a přenést
 * instanci jinam. Totéž potřebuje návratové okno (N7) i zkoušky
 * přechodu.
 */
final class BackupCommand extends Command
{
    protected $signature = 'freenetis:backup
        {--out= : složka, do které se archiv uloží místo odeslání na cíle}
        {--no-files : jen databáze, bez nahraných souborů}
        {--encrypt : zašifrovat archiv heslem z nastavení}
        {--disk=* : cíl, který přebije nastavení}';

    protected $description = 'Pořídí zálohu databáze a nahraných souborů.';

    public function handle(BackupConfiguration $configuration, CreateBackup $backup): int
    {
        $out = $this->option('out');
        $options = $this->optionsFor($configuration, is_string($out));

        try {
            $result = $backup->at(storage_path('app/backup-work'), $options, is_string($out) ? $out : null);
        } catch (UnreadableArchive $failure) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        $this->report($result->name, $result->bytes, $result->manifest->files, $result->destinations);

        if (is_string($out)) {
            $this->line('  → '.$result->localPath);
        } elseif ($result->destinations === []) {
            $this->warn('  Archiv nikam neodešel — nastav `backup_disks`, nebo použij `--out`.');
        }

        return self::SUCCESS;
    }

    /**
     * Nastavení aplikace, přebité přepínači pro jeden běh.
     *
     * `--out` znamená „ulož to sem", ne „ulož to sem a ještě to rozešli":
     * nacvičit obnovu nemá poslat archiv na S3. Cíl se při něm použije
     * jen tehdy, když ho někdo vyjmenoval `--disk`.
     */
    private function optionsFor(BackupConfiguration $configuration, bool $toFolder): BackupOptions
    {
        $options = $configuration->options();

        if ($this->option('no-files')) {
            $options = $options->withoutFiles();
        }

        if (! $this->option('encrypt')) {
            $options = $options->encryptedWith(null);
        }

        $chosen = [];

        foreach ((array) $this->option('disk') as $disk) {
            if (is_string($disk) && $disk !== '') {
                $chosen[] = $disk;
            }
        }

        if ($chosen !== []) {
            return $options->onDisks($chosen);
        }

        return $toFolder ? $options->onDisks([]) : $options;
    }

    /**
     * @param  array<string, array{sha256: string, bytes: int}>  $files
     * @param  list<string>  $destinations
     */
    private function report(string $name, int $bytes, array $files, array $destinations): void
    {
        $this->info($name.' — '.$this->size($bytes));
        $this->line('  databáze a '.count($files).' souborů');

        foreach ($destinations as $destination) {
            $this->line('  → '.$destination);
        }
    }

    private function size(int $bytes): string
    {
        return $bytes < 1048576
            ? round($bytes / 1024, 1).' kB'
            : round($bytes / 1048576, 1).' MB';
    }
}
