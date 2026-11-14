<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Kdo sleduje (`Watcher_Model`): uživatel, nebo skupina. Skupiny
 * zanikají s přechodem na spatie (5.5), hodnota v datech zůstává.
 */
enum WatcherSubject: int
{
    case User = 1;
    case Group = 2;
}
