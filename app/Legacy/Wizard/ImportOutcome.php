<?php

declare(strict_types=1);

namespace App\Legacy\Wizard;

/**
 * Jak dopadl krok nahrávání dat. Nenahrálo se a nepovedlo se nejsou
 * totéž: první je rozhodnutí správce, druhé důvod skončit.
 */
enum ImportOutcome
{
    case Loaded;
    case Skipped;
    case Failed;
}
