<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * What is watched (`Watcher_Model`). Discriminator of the polymorphic `fk_id`.
 */
enum WatchedKind: int
{
    case Work = 1;
    case WorkReport = 2;
    case Request = 3;
    case Ticket = 4;
}
