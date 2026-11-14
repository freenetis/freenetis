<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Jak se hlasovalo (`Vote_Model`).
 */
enum VoteChoice: int
{
    case Disagree = -1;
    case Abstain = 0;
    case Agree = 1;
}
