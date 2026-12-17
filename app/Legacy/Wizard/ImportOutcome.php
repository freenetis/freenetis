<?php

declare(strict_types=1);

namespace App\Legacy\Wizard;

/**
 * Not loaded and failed differ: the first is the admin's decision, the
 * second a reason to stop.
 */
enum ImportOutcome
{
    case Loaded;
    case Skipped;
    case Failed;
}
