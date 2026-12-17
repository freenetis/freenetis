<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Who watches (`Watcher_Model`). Groups go away with spatie roles; the value
 * stays in the data.
 */
enum WatcherSubject: int
{
    case User = 1;
    case Group = 2;
}
