<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Co se sleduje (`Watcher_Model`). Rozlišovač polymorfní vazby `fk_id`.
 */
enum WatchedKind: int
{
    case Work = 1;
    case WorkReport = 2;
    case Request = 3;
    case Ticket = 4;
}
