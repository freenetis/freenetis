<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * State of a connection request (`Connection_request_Model`).
 */
enum ConnectionRequestState: int
{
    case Undecided = 0;
    case Rejected = 1;
    case Approved = 2;
}
