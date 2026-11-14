<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Závažnost hlášení ve frontě logů (`Log_queue_Model`).
 */
enum LogQueueSeverity: int
{
    case FatalError = 0;
    case Error = 1;
    case Warning = 2;
    case Info = 3;
}
