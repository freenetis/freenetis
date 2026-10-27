<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;
use Closure;

/**
 * `freenetis:legacy:preflight` (F2b.1, 5.8) — co v Postgresu neprojde.
 * Jen čte, nic nemění. Při blokujícím nálezu bez rozhodnutí se převod
 * nespustí.
 */
final readonly class Preflight
{
    /** @param  list<Check>  $checks */
    public function __construct(
        private array $checks,
        private Cascades $cascades = new Cascades,
    ) {}

    /** Kolik kontrol proběhne — pro ukazatel průběhu. */
    public function steps(): int
    {
        return count($this->checks);
    }

    /** @param  (Closure(): mixed)|null  $advance  zavolá se po každé kontrole */
    public function run(SchemaMap $map, Resolutions $resolutions, ?Closure $advance = null): Report
    {
        $findings = [];

        foreach ($this->checks as $check) {
            foreach ($check->findings($map) as $finding) {
                $findings[] = $finding;
            }

            if ($advance instanceof Closure) {
                $advance();
            }
        }

        return $this->decided($map, new Report($findings), $resolutions);
    }

    /**
     * Týž report pod jinými rozhodnutími — bez nového čtení dat. Kaskády se
     * počítají znovu, protože na rozhodnutích závisejí.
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
