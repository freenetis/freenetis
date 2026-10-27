<?php

declare(strict_types=1);

namespace App\Console\Commands\Legacy;

use App\Legacy\Resolutions;
use App\Legacy\Wizard\Wizard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

use function Laravel\Prompts\error;

/**
 * `php artisan freenetis:migrate-from-legacy` (5.8)
 *
 * Průvodce převodem staré instalace: zkontroluje starou databázi, u každého
 * blokujícího nálezu se zeptá, co s ním, a rozhodnutí uloží do souboru
 * (`freenetis.legacy_resolutions`). Zkušební i ostrý běh pak dopadnou
 * stejně a jiná instance si rozhodne po svém.
 *
 * S `--no-interaction` se na nic neptá: bere rozhodnutí jen ze souboru
 * a při nerozhodnutém blokujícím nálezu skončí chybou.
 */
final class MigrateFromLegacyCommand extends Command
{
    protected $signature = 'freenetis:migrate-from-legacy
        {--resolutions= : soubor s rozhodnutími (výchozí podle freenetis.legacy_resolutions)}';

    protected $description = 'Provede převodem staré instalace — ptá se na každý blokující nález.';

    public function handle(Wizard $wizard): int
    {
        $path = $this->option('resolutions');
        $path = is_string($path) ? $path : Config::string('freenetis.legacy_resolutions');

        try {
            $resolutions = Resolutions::load($path);
        } catch (InvalidArgumentException $invalid) {
            error($invalid->getMessage());

            return self::FAILURE;
        }

        $done = $this->input->isInteractive()
            ? $wizard->guide($path, $resolutions)
            : $wizard->unattended($path, $resolutions);

        return $done ? self::SUCCESS : self::FAILURE;
    }
}
