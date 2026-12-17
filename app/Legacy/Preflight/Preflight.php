<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use Closure;
use Throwable;

/**
 * Finds what Postgres will not accept. It only reads; with an undecided
 * blocking finding the conversion does not start.
 */
final readonly class Preflight
{
    /** @param  list<Check>  $checks */
    public function __construct(
        private array $checks,
        private Cascades $cascades = new Cascades,
    ) {}

    /** The number of checks, for the progress bar. */
    public function steps(): int
    {
        return count($this->checks);
    }

    /** @param  (Closure(): mixed)|null  $advance  called after each check */
    public function run(SchemaMap $map, Resolutions $resolutions, ?Closure $advance = null): Report
    {
        $findings = [];

        foreach ($this->checks as $check) {
            try {
                foreach ($check->findings($map) as $finding) {
                    $findings[] = $finding;
                }
            } catch (Throwable $failure) {
                // One failed check must not bring the whole run down: over a
                // production copy it takes two minutes, and without a report the
                // admin knows nothing. The finding carries only the check's name
                // and the kind of error; details go to the log, because a database
                // exception carries values too.
                report($failure);

                $findings[] = new Finding(
                    'check.failed',
                    Severity::Blocker,
                    sprintf(
                        'Kontrola %s neproběhla (%s) — podrobnost je v logu. Bez ní se o datech nedá rozhodnout.',
                        class_basename($check),
                        class_basename($failure),
                    ),
                );
            }

            if ($advance instanceof Closure) {
                $advance();
            }
        }

        return $this->decided($map, new Report($findings), $resolutions);
    }

    /**
     * The same report under other decisions, without reading the data again.
     * Cascades are recomputed because they depend on the decisions.
     */
    public function decided(SchemaMap $map, Report $report, Resolutions $resolutions): Report
    {
        $checked = array_map(
            $resolutions->apply(...),
            array_values(array_filter($report->findings, static fn (Finding $finding): bool => ! $finding->isCascade())),
        );

        return new Report([...$checked, ...$this->cascades->findings($map, $checked, $resolutions)]);
    }
}
