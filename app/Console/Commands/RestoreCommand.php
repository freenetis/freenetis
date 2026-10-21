<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Backup\Archive;
use App\Domain\Backup\RestoreBackup;
use App\Domain\Backup\UnreadableArchive;
use Illuminate\Console\Command;

/**
 * `php artisan freenetis:restore cesta/k/archivu`
 *
 * Přepíše databázi i nahrané soubory, takže bez `--force` se nejdřív
 * zeptá a vypíše, čeho se to týká.
 */
final class RestoreCommand extends Command
{
    protected $signature = 'freenetis:restore
        {archive : cesta k archivu}
        {--force : neptat se na potvrzení}
        {--password= : heslo k zašifrovanému archivu}';

    protected $description = 'Obnoví databázi a nahrané soubory ze zálohy.';

    protected $help = <<<'TEXT'
    Obnova přepíše celou databázi i obsah disku `files`.

    Archiv z jiné verze schématu se odmítne: data nasazená do schématu,
    které je jinde, neselžou hned — selžou tím, že něco chybí.

    Na čisté instalaci potřebuješ NEJDŘÍV `APP_KEY`, teprve pak archiv.
    Přístupové údaje v nastavení jsou zašifrované tím klíčem a v archivu
    záměrně není; bez něj se nastavení obnoví, ale žádné tajemství se
    z něj nepřečte.
    TEXT;

    public function handle(RestoreBackup $restore): int
    {
        $archive = $this->argument('archive');

        if (! is_string($archive) || ! is_file($archive)) {
            $this->error('Takový archiv neexistuje.');

            return self::FAILURE;
        }

        $password = $this->option('password');

        try {
            if (! $this->confirmed($restore, $archive, is_string($password) ? $password : null)) {
                return self::FAILURE;
            }

            $report = $restore->from(
                $archive,
                storage_path('app/backup-work'),
                is_string($password) ? $password : null,
            );
        } catch (UnreadableArchive $failure) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        $this->info('Obnoveno: databáze a '.$report->restoredFiles.' souborů.');

        foreach (['chybí v archivu' => $report->missing, 'poškozené' => $report->corrupted] as $what => $paths) {
            if ($paths !== []) {
                $this->warn('  '.$what.': '.count($paths).' — '.implode(', ', array_slice($paths, 0, 5)));
            }
        }

        return $report->isClean() ? self::SUCCESS : self::FAILURE;
    }

    /** Vypíše, co se přepíše, a bez `--force` se zeptá. */
    private function confirmed(RestoreBackup $restore, string $archive, ?string $password): bool
    {
        $manifest = $restore->manifestOf(Archive::open($archive, $password));

        $this->line('Archiv z '.$manifest->createdAt);
        $this->line('  schéma: '.$manifest->schemaVersion);
        $this->line('  soubory: '.count($manifest->files));
        $this->warn('  Přepíše se celá databáze i obsah disku `files`.');

        if ($this->option('force')) {
            return true;
        }

        return $this->confirm('Pokračovat?', false);
    }
}
