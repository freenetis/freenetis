<?php

declare(strict_types=1);

namespace App\Console\Commands\Legacy;

use App\Legacy\Files\FileManifest;
use App\Legacy\Files\FileSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

/** Safe to run repeatedly before the cutover: unchanged files are not read again, and the legacy tree and database stay untouched. */
final class FilesCommand extends Command
{
    protected $signature = 'freenetis:legacy:files
        {source? : adresář se soubory staré instalace (media/upload); výchozí ten minulý}
        {--verify : jen přečíst uložené soubory znovu a ověřit je proti jejich jménu}';

    protected $description = 'Přenese soubory staré instalace do nového úložiště.';

    public function handle(FileSync $sync): int
    {
        $manifest = Config::string('freenetis.legacy_files_manifest');

        if ($this->option('verify') === true) {
            return $this->verify($sync, $manifest);
        }

        $source = $this->argument('source');
        $source = is_string($source) ? $source : FileManifest::load($manifest)->source();

        if ($source === null) {
            $this->error('Zadej adresář se soubory staré instalace (media/upload).');

            return self::FAILURE;
        }

        try {
            $bar = $this->output->createProgressBar($sync->records());
            $summary = $sync->run($source, $manifest, $bar->advance(...));
            $bar->finish();
        } catch (InvalidArgumentException $invalid) {
            $this->error($invalid->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->table(['', ''], $summary->rows());
        $this->info('Co chybí nebo nesedí s databází, ukáže preflight — rozhodne se o tom v průvodci.');

        return self::SUCCESS;
    }

    private function verify(FileSync $sync, string $manifest): int
    {
        $audit = $sync->audit($manifest);

        $this->table(['', ''], $audit->rows());

        foreach ([
            'Pod klíčem nic neleží u záznamů' => $audit->absent,
            'Jinou velikost, než se přenesla, má obsah záznamů' => $audit->resized,
            'Uložený obsah nesouhlasí se jménem u záznamů' => $audit->damaged,
        ] as $message => $ids) {
            if ($ids !== []) {
                $this->error($message.': '.implode(', ', array_slice($ids, 0, 20)).(count($ids) > 20 ? ' …' : ''));
            }
        }

        if (! $audit->fits()) {
            $this->error('Úložiště neodpovídá reportu přenosu.');

            return self::FAILURE;
        }

        $this->info('Počty i velikosti sedí s reportem přenosu a každý soubor odpovídá svému jménu.');

        return self::SUCCESS;
    }
}
