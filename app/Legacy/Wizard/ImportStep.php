<?php

declare(strict_types=1);

namespace App\Legacy\Wizard;

use App\Legacy\Import\Importer;
use App\Legacy\Import\ImportFailure;
use App\Legacy\Import\LeftBehindExport;
use App\Legacy\Import\Protocol;
use App\Legacy\Import\Step;
use App\Legacy\Import\StepResult;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Report;
use App\Legacy\Resolutions;
use Illuminate\Support\Facades\Config;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\progress;
use function Laravel\Prompts\table;
use function Laravel\Prompts\warning;

/**
 * Poslední krok průvodce: nabídne export tabulek, které se nepřenášejí,
 * a po potvrzení nahraje data (F2b.2) a vypíše protokol.
 */
final readonly class ImportStep
{
    public function __construct(
        private Importer $importer,
        private LeftBehindExport $export,
    ) {}

    public function run(Report $report, Resolutions $resolutions, string $target, bool $interactive): ImportOutcome
    {
        info('Žádný blokující nález nezůstal bez rozhodnutí.');

        if ($interactive && ! $this->confirmed($report, $target)) {
            info('Nic se nenahrálo. Rozhodnutí zůstávají uložená.');

            return ImportOutcome::Skipped;
        }

        try {
            $results = $this->load($report, $resolutions, $interactive);
        } catch (ImportFailure $failure) {
            error($failure->getMessage());
            warning('Hotové tabulky zůstávají nahrané. Po opravě spusť průvodce znovu — import naváže, kde skončil.');

            return ImportOutcome::Failed;
        }

        $this->protocol($results);

        return ImportOutcome::Loaded;
    }

    private function confirmed(Report $report, string $target): bool
    {
        $leftBehind = array_values(array_filter($report->findings, static fn (Finding $finding): bool => $finding->code === 'table.left_behind' && $finding->table !== null));

        if ($leftBehind !== [] && confirm(
            label: sprintf('Vyexportovat nepřenášené tabulky (%d) do CSV?', count($leftBehind)),
            default: false,
            hint: 'Zrušené moduly a místní rozšíření se do nové verze nepřenesou. Soubory obsahují data členů.',
        )) {
            $directory = dirname(Config::string('freenetis.legacy_protocol')).'/left-behind';
            $this->export->export(array_map(static fn (Finding $finding): string => (string) $finding->table, $leftBehind), $directory);
            info("Vyexportováno do {$directory}.");
        }

        return confirm(
            label: "Nahrát data do {$target}?",
            default: false,
            hint: 'Stará databáze se jen čte. Přerušený import stačí spustit znovu — pokračuje, kde skončil.',
        );
    }

    /** @return list<StepResult> */
    private function load(Report $report, Resolutions $resolutions, bool $interactive): array
    {
        if (! $interactive) {
            return $this->importer->run($report, $resolutions);
        }

        $progress = progress('Nahrávám data', count($this->importer->steps($report)));
        $progress->start();
        $results = $this->importer->run($report, $resolutions, static function (Step $step) use ($progress): void {
            $progress->hint($step->key())->advance();
        });
        $progress->finish();

        return $results;
    }

    /** @param  list<StepResult>  $results */
    private function protocol(array $results): void
    {
        $changes = Protocol::changes($results);

        if ($changes !== []) {
            table(['co se změnilo', 'řádků'], $changes);
        }

        $path = Config::string('freenetis.legacy_protocol');
        Protocol::save($path, $results);
        info("Data jsou nahraná. Protokol: {$path}");
    }
}
