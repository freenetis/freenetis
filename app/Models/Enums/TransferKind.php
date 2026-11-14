<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Proč transfer vznikl (`Transfer_Model`). Hodnoty `OUTER_TRANSFERS`
 * a `INNER_TRANSFERS` staré verze tady nejsou — to nejsou hodnoty
 * sloupce, ale skupiny ve filtru výpisu.
 */
enum TransferKind: int
{
    case MemberFee = 1;
    case EntranceFee = 2;
    case VoipUnaccountedFee = 3;
    case VoipAccountedFee = 4;
    case DeviceFee = 5;
}
