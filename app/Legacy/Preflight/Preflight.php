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
    public function __construct(private array $checks) {}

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
                $findings[] = $resolutions->apply($finding);
            }

            if ($advance instanceof Closure) {
                $advance();
            }
        }

        return new Report($findings);
    }
}
