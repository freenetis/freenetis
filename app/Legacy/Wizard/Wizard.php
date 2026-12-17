<?php

declare(strict_types=1);

namespace App\Legacy\Wizard;

use App\Legacy\Decision;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\FindingsTable;
use App\Legacy\Preflight\Preflight;
use App\Legacy\Preflight\Report;
use App\Legacy\Preflight\Severity;
use App\Legacy\Resolutions;
use App\Legacy\Schema\LegacySchema;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\progress;
use function Laravel\Prompts\select;
use function Laravel\Prompts\table;

/**
 * The conversion wizard: source and target → files → preflight →
 * decisions on blocking findings → summary → conversion.
 *
 * Blocking findings are decided by the installation's admin, not by code:
 * one installation deletes orphaned rows, another keeps them without the
 * reference. Every decision is saved at once, so an interrupted wizard
 * resumes and the next run asks only about what is new.
 */
final readonly class Wizard
{
    public function __construct(
        private Preflight $preflight,
        private SchemaMap $map,
        private DecisionPrompt $prompt,
        private ImportStep $import,
        private VerifyStep $verify,
        private FilesStep $files,
    ) {}

    /** @return bool false means the conversion cannot continue */
    public function guide(string $path, Resolutions $resolutions): bool
    {
        if (! $this->introduce($path, $resolutions)) {
            return true;
        }

        $this->files->run();
        $report = $this->check($resolutions, interactive: true);

        if ($report->unresolvable() !== []) {
            return $this->stuck($report);
        }

        if (! $this->acknowledge($report)) {
            return true;
        }

        return $this->review($report, $this->decideOpen($report, $resolutions, $path), $path);
    }

    /** No questions: decisions come from the file only (repeated trial runs). */
    public function unattended(string $path, Resolutions $resolutions): bool
    {
        $report = $this->check($resolutions, interactive: false);

        table(FindingsTable::HEADERS, FindingsTable::rows($report->findings));

        $open = count($report->openBlockers());

        if ($open > 0) {
            error("Blokujících nálezů bez rozhodnutí: {$open}. Rozhodni o nich v průvodci (bez --no-interaction), nebo je dopiš do {$path}.");

            return false;
        }

        return $this->convert($report, $resolutions, interactive: false);
    }

    private function introduce(string $path, Resolutions $resolutions): bool
    {
        try {
            $version = $this->map->legacy->schemaVersion() ?? 'neznámá';
        } catch (QueryException) {
            $version = 'neznámá';
        }

        note(implode(PHP_EOL, [
            'Převod staré instalace FreenetIS',
            '',
            'Čte ze:      '.$this->where(LegacySchema::CONNECTION)." (verze schématu {$version}, tabulek ".count($this->map->legacy->tables()).')',
            'Píše do:     '.$this->where(Config::string('database.default')),
            "Rozhodnutí:  {$path} (uložených {$resolutions->count()})",
            '',
            'Stará databáze se jen čte, nic se v ní nezmění.',
        ]));

        return confirm('Zkontrolovat starou databázi?');
    }

    private function check(Resolutions $resolutions, bool $interactive): Report
    {
        if (! $interactive) {
            return $this->preflight->run($this->map, $resolutions);
        }

        $progress = progress('Kontroluji starou databázi', $this->preflight->steps());
        $progress->start();
        $report = $this->preflight->run($this->map, $resolutions, $progress->advance(...));
        $progress->finish();

        return $report;
    }

    private function stuck(Report $report): bool
    {
        table(['nález', 'popis'], array_map(
            static fn (Finding $finding): array => [$finding->code, $finding->message],
            $report->unresolvable(),
        ));
        error('Tohle se rozhodnutím vyřešit nedá. Oprav to ve staré instalaci a spusť průvodce znovu.');

        return false;
    }

    private function acknowledge(Report $report): bool
    {
        $notices = $report->notices();

        if ($notices === []) {
            return true;
        }

        table(FindingsTable::HEADERS, FindingsTable::rows($notices));
        note('Informace popisují, co převod opraví sám a zapíše do protokolu. Varování převod nezastaví, ale stojí za přečtení.');

        $warnings = count(array_filter($notices, static fn (Finding $finding): bool => $finding->severity === Severity::Warning));

        return confirm($warnings > 0 ? "Varování ({$warnings}) jsou přečtená, pokračovat?" : 'Pokračovat?');
    }

    /**
     * Asks as long as new undecided findings appear: a decision to delete
     * rows may take others with it (cascade), which then need a decision too.
     */
    private function decideOpen(Report $report, Resolutions $resolutions, string $path): Resolutions
    {
        $asked = [];

        while (($open = $this->unasked($report, $asked)) !== []) {
            info(sprintf('Blokujících nálezů k rozhodnutí: %d. Každé rozhodnutí se hned ukládá do %s.', count($open), $path));

            foreach ($open as $index => $finding) {
                $asked[] = $finding->code.' '.$finding->place();
                $resolutions = $this->decide($finding, sprintf('[%d/%d]', $index + 1, count($open)), $resolutions, $path);
            }

            $report = $this->preflight->decided($this->map, $report, $resolutions);
        }

        return $resolutions;
    }

    /**
     * @param  list<string>  $asked
     * @return list<Finding>
     */
    private function unasked(Report $report, array $asked): array
    {
        return array_values(array_filter(
            $report->openBlockers(),
            static fn (Finding $finding): bool => ! in_array($finding->code.' '.$finding->place(), $asked, true),
        ));
    }

    private function decide(Finding $finding, string $position, Resolutions $resolutions, string $path): Resolutions
    {
        $decision = $this->prompt->ask($finding, $position, $resolutions->decisionFor($finding));

        if (! $decision instanceof Decision) {
            return $resolutions;
        }

        $decided = $resolutions->with($decision);
        $decided->save($path);

        return $decided;
    }

    private function review(Report $report, Resolutions $resolutions, string $path): bool
    {
        while (true) {
            $current = $this->preflight->decided($this->map, $report, $resolutions);

            if ($current->blockers() === []) {
                return $this->convert($current, $resolutions);
            }

            $this->summarize($current->blockers(), $resolutions);
            $open = count($current->openBlockers());

            $next = (string) select(
                label: $open > 0 ? "Co dál? Nerozhodnuto: {$open}" : 'Co dál?',
                options: ($open === 0 ? ['convert' => 'Pokračovat k převodu'] : []) + [
                    'change' => 'Rozhodnout nebo změnit rozhodnutí',
                    'quit' => 'Skončit — rozhodnutí zůstanou uložená',
                ],
            );

            if ($next !== 'change') {
                return $next === 'convert' ? $this->convert($current, $resolutions) : $this->leave($path, $open);
            }

            $resolutions = $this->change($current->blockers(), $resolutions, $path);
        }
    }

    /** @param  list<Finding>  $blockers */
    private function summarize(array $blockers, Resolutions $resolutions): void
    {
        table(['kde', 'nález', 'řádků', 'rozhodnutí'], array_map(static function (Finding $finding) use ($resolutions): array {
            $decision = $resolutions->decisionFor($finding);

            return [$finding->place(), $finding->code, number_format($finding->count, 0, ',', ' '), $decision instanceof Decision ? Choices::describe($decision) : '— nerozhodnuto —'];
        }, $blockers));
    }

    /** @param  list<Finding>  $blockers */
    private function change(array $blockers, Resolutions $resolutions, string $path): Resolutions
    {
        $options = [];

        foreach ($blockers as $index => $finding) {
            $decision = $resolutions->decisionFor($finding);
            $options["#{$index}"] = $finding->place().' — '.($decision instanceof Decision ? Choices::describe($decision) : 'nerozhodnuto');
        }

        $chosen = (int) substr((string) select('Který nález?', $options, scroll: 15), 1);

        return $this->decide($blockers[$chosen], '', $resolutions, $path);
    }

    private function leave(string $path, int $open): bool
    {
        info("Rozhodnutí jsou uložená v {$path}. Průvodce příště naváže tam, kde skončil.");

        return $open === 0;
    }

    /** The conversion is done only once the verification matches. */
    private function convert(Report $report, Resolutions $resolutions, bool $interactive = true): bool
    {
        return match ($this->import->run($report, $resolutions, $this->where(Config::string('database.default')), $interactive)) {
            ImportOutcome::Loaded => $this->verify->run($interactive),
            ImportOutcome::Skipped => true,
            ImportOutcome::Failed => false,
        };
    }

    private function where(string $connection): string
    {
        $setting = static function (string $key) use ($connection): string {
            $value = Config::get("database.connections.{$connection}.{$key}");

            return is_scalar($value) ? (string) $value : '?';
        };

        return "{$setting('driver')}://{$setting('host')}:{$setting('port')}/{$setting('database')}";
    }
}
