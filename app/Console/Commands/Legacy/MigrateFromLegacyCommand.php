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
 * The decisions are saved to a file (`freenetis.legacy_resolutions`), so the trial and the real run end the same.
 * With `--no-interaction` it only reads that file and fails on an undecided blocking finding.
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
