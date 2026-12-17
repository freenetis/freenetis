<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Who may dismiss the message themselves (`Message_Model`).
 */
enum SelfCancel: int
{
    case Disabled = 0;
    case Member = 1;
    case IpAddress = 2;
}
