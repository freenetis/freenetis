<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Issued or received invoice (`Invoice_Model`). Not a boolean although the
 * column is `tinyint(1)`, hence an enum.
 */
enum InvoiceDirection: int
{
    case Issued = 0;
    case Received = 1;
}
