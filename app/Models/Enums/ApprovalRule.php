<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Jak se schvalovací kolo vyhodnocuje (`Approval_type_Model`): podle
 * většiny odevzdaných hlasů, nebo podle většiny všech oprávněných.
 */
enum ApprovalRule: int
{
    case Simple = 1;
    case Absolute = 2;
}
