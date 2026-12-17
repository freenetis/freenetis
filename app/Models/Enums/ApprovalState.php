<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Approval state (`Vote_Model::STATE_*`). Held by a request (`requests.state`)
 * and by a work (`jobs.state`, written from `Vote_Model::get_state()`).
 */
enum ApprovalState: int
{
    case New = 0;
    case Open = 1;
    case Rejected = 2;
    case Approved = 3;
}
