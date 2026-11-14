<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Jak často se naplánovaná činnost spouští (`Time_Activity_Rule`). Nesou ji
 * automatická aktivace zpráv a automatické stahování bankovních výpisů —
 * oba modely staré verze z té knihovny dědí, takže konstanty nejsou
 * v modelu, ale v `application/libraries/Time_Activity_Rule.php`.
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
