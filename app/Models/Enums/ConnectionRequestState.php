<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Stav žádosti o připojení (`Connection_request_Model`).
 */
enum ConnectionRequestState: int
{
    case Undecided = 0;
    case Rejected = 1;
    case Approved = 2;
}
