<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * O čem se hlasuje (`Vote_Model`). Je to zároveň rozlišovač polymorfní
 * vazby `fk_id` — `morphTo()` ho dostane s mapou typů.
 */
enum VotedKind: int
{
    case Work = 1;
    case WorkReport = 2;
    case Request = 3;
}
