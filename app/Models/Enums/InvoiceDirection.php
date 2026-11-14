<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Faktura vydaná, nebo přijatá (`Invoice_Model`). Není to pravda/nepravda,
 * i když je sloupec `tinyint(1)` — proto výčet.
 */
enum InvoiceDirection: int
{
    case Issued = 0;
    case Received = 1;
}
