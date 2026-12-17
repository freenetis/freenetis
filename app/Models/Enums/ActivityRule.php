<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * How often a scheduled activity runs. Shared by message auto-activation and
 * bank statement auto-download; the legacy constants live in
 * `application/libraries/Time_Activity_Rule.php`, not in a model.
 */
enum ActivityRule: int
{
    case Monthly = 1;
    case Weekly = 2;
    case Daily = 3;
    case DailyOnWorkingDays = 4;
    case Hourly = 5;
    case AfterDeduction = 6;
}
