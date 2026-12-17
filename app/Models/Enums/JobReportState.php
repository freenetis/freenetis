<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * State of a work report (`Job_report_Model`).
 */
enum JobReportState: int
{
    case New = 1;
    case Closed = 2;
    case ForInvoicing = 3;
    case Invoiced = 4;
}
