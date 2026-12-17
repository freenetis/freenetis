<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Why a transfer was made (`Transfer_Model`). Legacy `OUTER_TRANSFERS` and
 * `INNER_TRANSFERS` are listing filter groups, not column values.
 */
enum TransferKind: int
{
    case MemberFee = 1;
    case EntranceFee = 2;
    case VoipUnaccountedFee = 3;
    case VoipAccountedFee = 4;
    case DeviceFee = 5;
}
