<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Support request or proposal (`Request_Model`).
 */
enum RequestKind: int
{
    case Support = 0;
    case Proposal = 1;
}
