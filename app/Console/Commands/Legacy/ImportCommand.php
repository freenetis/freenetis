<?php

declare(strict_types=1);

namespace App\Console\Commands\Legacy;

use App\Legacy\Import\Importer;
use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\Protocol;
use App\Legacy\Import\Step;
use App\Legacy\Import\StepResult;
use App\Legacy\Preflight\FindingsTable;
use App\Legacy\Preflight\Preflight;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

/**
 * `php artisan freenetis:legacy:import` (F2b.2, 5.8)
 *
 * Nahraje data staré instalace do zmigrovaného, prázdného Postgresu. Nejdřív
 * proběhne preflight: při blokujícím nálezu bez rozhodnutí se nic nenahraje.
 * Přerušený import pokračuje tam, kde skončil. Stará databáze se jen čte.
 */
final class ImportCommand extends Command
{
    protected $signature = 'freenetis:legacy:import
        {--resolutions= : soubor s rozhodnutími (výchozí podle freenetis.legacy_resolutions)}';

    protected $description = 'Nahraje data staré instalace do nové databáze (po preflightu).';

    public function handle(Preflight $preflight, SchemaMap $map, Importer $importer): int
    {
        $path = $this->option('resolutions');

        try {
            $resolutions = Resolutions::load(is_string($path) ? $path : Config::string('freenetis.legacy_resolutions'));
            $report = $preflight->run($map, $resolutions);

            if (! $report->canConvert()) {
                $this->table(FindingsTable::HEADERS, FindingsTable::rows($report->openBlockers()));
                $this->error('Blokující nálezy bez rozhodnutí — rozhodni o nich v průvodci `freenetis:migrate-from-legacy`.');

                return self::FAILURE;
            }

            $results = $importer->run($report, $resolutions, $this->progress(...));
        } catch (InvalidArgumentException|ImportFailure $failure) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        $this->report($results);

        return self::SUCCESS;
    }

    private function progress(Step $step, ?StepResult $result): void
    {
        $this->line($result instanceof StepResult
            ? sprintf('  %-40s %10s řádků  %6.1f s', $step->key(), number_format($result->written, 0, ',', ' '), $result->seconds)
            : sprintf('  %-40s hotovo z dřívějška', $step->key()));
    }

    /** @param  list<StepResult>  $results */
    private function report(array $results): void
    {
        $changes = Protocol::changes($results);

        if ($changes !== []) {
            $this->table(['co se změnilo', 'řádků'], $changes);
        }

        $path = Config::string('freenetis.legacy_protocol');
        Protocol::save($path, $results);
        $this->info("Import je hotový. Protokol: {$path}");
    }
}
