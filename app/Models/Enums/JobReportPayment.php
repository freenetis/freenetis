<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Čím se výkaz platí (`Job_report_Model`).
 */
enum JobReportPayment: int
{
    case Credit = 0;
    case Cash = 1;
    case Other = 2;
}
