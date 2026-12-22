<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Acl\AclConversion;
use App\Legacy\Activity\ActivityConversion;
use App\Legacy\Files\ThumbnailLinks;
use App\Legacy\Preflight\Checks\SettingsCheck;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Report;
use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use App\Legacy\Settings\SettingsConversion;
use App\Support\Tenancy\Tenancy;
use Closure;
use Illuminate\Support\Facades\DB;
use PDOException;

/**
 * Loads legacy data into the migrated Postgres, table by table.
 *
 * It runs only over a preflight report with no open blocking finding and
 * only into an empty target; the seeded catalogue (roles, permissions,
 * settings) does not count, legacy has no such tables. Every step is
 * a transaction; an interrupted import resumes at the first unfinished one.
 */
final readonly class Importer
{
    public function __construct(
        private SchemaMap $map,
        private TableImport $tables,
        private DeferredFill $fills,
        private AclConversion $acl,
        private SettingsConversion $settings,
        private ActivityConversion $activity,
        private ImportLog $log,
        private FirstTenant $firstTenant,
        private Tenancy $tenancy,
    ) {}

    public function plan(): ImportPlan
    {
        return ImportPlan::for($this->map);
    }

    /** @return list<Step> every step the import takes over the report */
    public function steps(Report $report): array
    {
        return [...$this->plan()->steps, ...$this->closing($report)];
    }

    /**
     * @param  (Closure(Step, StepResult|null): mixed)|null  $after  called after each step; null means the step was done earlier
     * @return list<StepResult> the protocol of the whole import
     */
    public function run(Report $report, Resolutions $resolutions, ?Closure $after = null): array
    {
        if (! $report->canConvert()) {
            throw new ImportFailure('Preflight hlásí blokující nálezy bez rozhodnutí; import se nespustí.');
        }

        $plan = $this->plan();
        $this->checkFates($report, $resolutions);
        $this->prepare($plan, $resolutions);

        $this->tenancy->within($this->firstTenant->ensure(), function () use ($plan, $report, $resolutions, $after): void {
            foreach ([...$plan->steps, ...$this->closing($report)] as $step) {
                $result = $this->log->done($step) ? null : $this->transaction($step, $plan, $report, $resolutions);

                if ($after instanceof Closure) {
                    $after($step, $result);
                }
            }
        });

        $results = $this->log->results();
        $this->log->finish();

        return $results;
    }

    /**
     * Decisions are checked over all tables before the first row is written:
     * `Fate::forTable()` rejects a finding that names no rows, and the import
     * would otherwise stop at that table, half-way, with steps already done.
     */
    private function checkFates(Report $report, Resolutions $resolutions): void
    {
        foreach ($this->map->convertedTables() as $table) {
            $fates = $this->fates($table, $report, $resolutions);

            if ($table === 'members') {
                OperatorStep::refuseWithout($fates);
            }
        }
    }

    /** Nothing is loaded into a target with data, unless the import that put them there resumes. */
    private function prepare(ImportPlan $plan, Resolutions $resolutions): void
    {
        // Pairing by name gives an empty plan over an unmigrated target, and
        // the import would "finish" without a single write.
        if ($plan->steps === []) {
            throw new ImportFailure('Není co nahrát: cíl nemá ani jednu tabulku staré verze. Zmigroval jsi ho (`php artisan migrate`) a míří připojení, kam má?');
        }

        $resuming = $this->log->exists();
        $filled = [];

        foreach ($plan->steps as $step) {
            if (! $step->isFill() && ! $step->semantic && (! $resuming || ! $this->log->done($step)) && DB::table($step->table)->exists()) {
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
     * Permissions come after all tables: they are assigned to users, who
     * must all be in the target. So does the audit log, which names them.
     *
     * @return list<Step>
     */
    private function closing(Report $report): array
    {
        return [
            ...$this->recalculates($report) ? [Step::fill('accounts', 'balance')] : [],
            ...in_array(SettingsConversion::TABLE, $this->map->legacy->tables(), true) ? [Step::semantic('settings')] : [],
            ...in_array('files', $this->map->convertedTables(), true) ? [Step::semantic('thumbnails')] : [],
            ...in_array(ActivityConversion::TABLE, $this->map->legacy->tables(), true) ? [Step::semantic('activity')] : [],
            ...$this->convertsAcl() ? [Step::semantic('acl')] : [],
        ];
    }

    /** An installation without ACL tables is not an error; it has nothing to convert. */
    private function convertsAcl(): bool
    {
        return array_diff(AclConversion::TABLES, $this->map->legacy->tables()) === [];
    }

    /** The step and its record share a transaction; a database error says in which step it happened. */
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
        $fates = $this->fates($step->table, $report, $resolutions);

        return match (true) {
            $step->key() === AclConversion::STEP => $this->acl->run(),
            $step->key() === SettingsConversion::STEP => $this->settings->run($this->settingValues($report, $resolutions)),
            $step->key() === OperatorStep::STEP => OperatorStep::run(),
            $step->key() === ThumbnailLinks::STEP => ThumbnailLinks::run(),
            $step->key() === ActivityConversion::STEP => $this->activity->run(),
            $step->key() === 'accounts.balance' && $this->recalculates($report) => BalanceRecalculation::run(),
            $step->isFill() => $this->fills->run($step->table, (string) $step->column, $fates),
            default => $this->tables->run($step->table, $fates, $plan->deferredColumns($step->table)),
        };
    }

    /** @return list<Fate> fates of the legacy rows a converted table is read from */
    private function fates(string $table, Report $report, Resolutions $resolutions): array
    {
        return Fate::forTable($this->map->source($table), $report->findings, static fn (Finding $finding): ?string => $resolutions->decisionFor($finding)?->value);
    }

    /**
     * Values the admin supplied for settings that do not fit their type;
     * where the decision was `keep` the default holds and nothing is here.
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
