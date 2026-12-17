<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * How a work report is paid (`Job_report_Model`).
 */
enum JobReportPayment: int
{
    case Credit = 0;
    case Cash = 1;
    case Other = 2;
}
