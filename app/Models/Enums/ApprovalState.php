<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Stav schvalování (`Vote_Model::STATE_NEW` a dál). Nese ho žádost
 * (`requests.state`, kde má stará verze tytéž konstanty i ve vlastním
 * modelu) a práce (`jobs.state`, kam ho zapisuje `Vote_Model::get_state()`
 * — `controllers/works.php:411`).
 */
enum ApprovalState: int
{
    case New = 0;
    case Open = 1;
    case Rejected = 2;
    case Approved = 3;
}
