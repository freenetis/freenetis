<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * State of a log queue report (`Log_queue_Model`).
 */
enum LogQueueState: int
{
    case New = 0;
    case Closed = 1;
}
