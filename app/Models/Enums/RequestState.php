<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Stav žádosti (`Request_Model`).
 */
enum RequestState: int
{
    case New = 0;
    case Open = 1;
    case Rejected = 2;
    case Approved = 3;
}
