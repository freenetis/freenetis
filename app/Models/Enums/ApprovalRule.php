<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * How an approval round is decided (`Approval_type_Model`): by majority of cast
 * votes, or of everyone entitled to vote.
 */
enum ApprovalRule: int
{
    case Simple = 1;
    case Absolute = 2;
}
