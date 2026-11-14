<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Acl\AclConversion;
use App\Legacy\Files\ThumbnailLinks;
use App\Legacy\Preflight\Checks\SettingsCheck;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Report;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use App\Legacy\Settings\SettingsConversion;
use Closure;
use Illuminate\Support\Facades\DB;
use PDOException;

/**
 * `freenetis:legacy:import` (F2b.2, 5.8) — data ze staré databáze do
 * zmigrovaného Postgresu, tabulku po tabulce.
 *
 * Běží jen nad reportem preflightu bez otevřeného blokujícího nálezu
 * a jen do prázdného cíle; seedovaný katalog (role, oprávnění, nastavení)
 * se nepočítá, ve staré databázi takové tabulky nejsou. Každý krok je
 * transakce; přerušený import pokračuje prvním nedokončeným.
 */
final readonly class Importer
{
    public function __construct(
        private SchemaMap $map,
        private TableImport $tables,
        private DeferredFill $fills,
        private AclConversion $acl,
        private SettingsConversion $settings,
        private ImportLog $log,
    ) {}

    public function plan(): ImportPlan
    {
        return ImportPlan::for($this->map);
    }

    /** @return list<Step> všechny kroky, které import nad reportem udělá */
    public function steps(Report $report): array
    {
        return [...$this->plan()->steps, ...$this->closing($report)];
    }

    /**
     * @param  (Closure(Step, StepResult|null): mixed)|null  $after  po každém kroku; null = krok byl hotový z dřívějška
     * @return list<StepResult> protokol celého importu
     */
    public function run(Report $report, Resolutions $resolutions, ?Closure $after = null): array
    {
        if (! $report->canConvert()) {
            throw new ImportFailure('Preflight hlásí blokující nálezy bez rozhodnutí; import se nespustí.');
        }

        $plan = $this->plan();
        $this->checkFates($report, $resolutions);
        $this->prepare($plan, $resolutions);

        foreach ([...$plan->steps, ...$this->closing($report)] as $step) {
            $result = $this->log->done($step) ? null : $this->transaction($step, $plan, $report, $resolutions);

            if ($after instanceof Closure) {
                $after($step, $result);
            }
        }

        $results = $this->log->results();
        $this->log->finish();

        return $results;
    }

    /**
     * Rozhodnutí se ověří nad všemi tabulkami, než se zapíše první řádek.
     *
     * `Fate::forTable()` odmítne nález, který nejmenuje řádky, takže by se
     * jinak import zastavil až u té tabulky — v půlce, s hotovými kroky za
     * sebou.
     */
    private function checkFates(Report $report, Resolutions $resolutions): void
    {
        foreach ($this->map->convertedTables() as $table) {
            Fate::forTable($table, $report->findings, static fn (Finding $finding): ?string => $resolutions->decisionFor($finding)?->value);
        }
    }

    /** Do cíle s daty se nenahrává — leda pokračuje import, který tam data dal. */
    private function prepare(ImportPlan $plan, Resolutions $resolutions): void
    {
        // Párování podle jména dá nad nezmigrovaným cílem prázdný plán
        // a import by „proběhl" bez jediného zápisu.
        if ($plan->steps === []) {
            throw new ImportFailure('Není co nahrát: cíl nemá ani jednu tabulku staré verze. Zmigroval jsi ho (`php artisan migrate`) a míří připojení, kam má?');
        }

        $resuming = $this->log->exists();
        $filled = [];

        foreach ($plan->steps as $step) {
            if (! $step->isFill() && (! $resuming || ! $this->log->done($step)) && DB::table($step->table)->exists()) {
                $filled[] = $step->table;
            }
        }

        if ($filled !== []) {
            throw new ImportFailure('Cílová databáze už obsahuje data ('.implode(', ', array_slice($filled, 0, 10)).'). Import nahrává jen do prázdné databáze po `php artisan migrate`.');
        }

        if ($resuming && $this->log->resolutions() !== $resolutions->fingerprint()) {
            throw new ImportFailure('Rozhodnutí se od přerušeného běhu změnila. Nahrané tabulky nesou ta dřívější, takže by převod vznikl napůl podle jedněch a napůl podle druhých — buď rozhodnutí vrať, nebo začni načisto do prázdné databáze.');
        }

        if (! $resuming) {
            $this->log->start($resolutions->fingerprint());
        }
    }

    /**
     * Kroky po nahrání všech tabulek: oprávnění až tady, protože je přiřazují
     * uživatelům, a ti musí být v cíli celí.
     *
     * @return list<Step>
     */
    private function closing(Report $report): array
    {
        return [
            ...$this->recalculates($report) ? [Step::fill('accounts', 'balance')] : [],
            ...in_array(SettingsConversion::TABLE, $this->map->legacy->tables(), true) ? [Step::semantic('settings')] : [],
            ...in_array('files', $this->map->convertedTables(), true) ? [Step::semantic('thumbnails')] : [],
            ...$this->convertsAcl() ? [Step::semantic('acl')] : [],
        ];
    }

    /** Instalace bez ACL tabulek není chyba — nemá jen co převádět. */
    private function convertsAcl(): bool
    {
        return array_diff(AclConversion::TABLES, $this->map->legacy->tables()) === [];
    }

    /** Krok i záznam o něm v jedné transakci; chyba databáze řekne, ve kterém kroku nastala. */
    private function transaction(Step $step, ImportPlan $plan, Report $report, Resolutions $resolutions): StepResult
    {
        try {
            return DB::transaction(function () use ($step, $plan, $report, $resolutions): StepResult {
                $result = $this->step($step, $plan, $report, $resolutions);
                $this->log->record($result);

                return $result;
            });
        } catch (PDOException $failure) {
            throw new ImportFailure("{$step->key()}: {$failure->getMessage()}", 0, $failure);
        }
    }

    private function step(Step $step, ImportPlan $plan, Report $report, Resolutions $resolutions): StepResult
    {
        $fates = Fate::forTable($step->table, $report->findings, static fn (Finding $finding): ?string => $resolutions->decisionFor($finding)?->value);

        return match (true) {
            $step->key() === AclConversion::STEP => $this->acl->run(),
            $step->key() === SettingsConversion::STEP => $this->settings->run($this->settingValues($report, $resolutions)),
            $step->key() === ThumbnailLinks::STEP => ThumbnailLinks::run(),
            $step->key() === 'accounts.balance' && $this->recalculates($report) => BalanceRecalculation::run(),
            $step->isFill() => $this->fills->run($step->table, (string) $step->column, $fates),
            default => $this->tables->run($step->table, $fates, $plan->deferredColumns($step->table)),
        };
    }

    /**
     * Hodnoty, které správce doplnil u nastavení, co se do svého typu
     * nevejde; kde rozhodl `keep`, zůstává výchozí a tady není.
     *
     * @return array<string, string>
     */
    private function settingValues(Report $report, Resolutions $resolutions): array
    {
        $values = [];

        foreach ($report->findings as $finding) {
            $decision = $finding->code === SettingsCheck::CODE ? $resolutions->decisionFor($finding) : null;

            if ($decision?->action === Resolutions::SET_VALUE && is_string($decision->value) && is_string($finding->column)) {
                $values[$finding->column] = $decision->value;
            }
        }

        return $values;
    }

    private function recalculates(Report $report): bool
    {
        return array_filter($report->findings, static fn (Finding $finding): bool => $finding->code === 'money.balance_drift' && $finding->resolution === 'recalculate') !== [];
    }
}
