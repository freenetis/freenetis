<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Stav e-mailu ve frontě (`Email_queue_Model`).
 */
enum EmailState: int
{
    case New = 0;
    case Sent = 1;
    case Failed = 2;
    case Read = 3;
    case Received = 4;
}
