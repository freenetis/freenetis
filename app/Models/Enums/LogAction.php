<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Co se se záznamem stalo (`Log_Model`).
 */
enum LogAction: int
{
    case Added = 1;
    case Deleted = 2;
    case Updated = 3;
}
