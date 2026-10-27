<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

use App\Legacy\Resolutions;
use App\Legacy\Schema\SchemaMap;

/**
 * `freenetis:legacy:preflight` (F2b.1, 5.8) — co v Postgresu neprojde.
 * Jen čte, nic nemění. Při blokujícím nálezu bez rozhodnutí se převod
 * nespustí.
 */
final readonly class Preflight
{
    /** @param  iterable<Check>  $checks */
    public function __construct(private iterable $checks) {}

    public function run(SchemaMap $map, Resolutions $resolutions): Report
    {
        $findings = [];

        foreach ($this->checks as $check) {
            foreach ($check->findings($map) as $finding) {
                $findings[] = $resolutions->apply($finding);
            }
        }

        return new Report($findings);
    }
}
