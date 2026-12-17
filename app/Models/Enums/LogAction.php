<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * What happened to the record (`Log_Model`).
 */
enum LogAction: int
{
    case Added = 1;
    case Deleted = 2;
    case Updated = 3;
}
