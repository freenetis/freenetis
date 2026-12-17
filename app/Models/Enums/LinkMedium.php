<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * The medium a link runs over (`Link_Model`).
 */
enum LinkMedium: int
{
    case Roaming = 1;
    case Air = 2;
    case Cable = 3;
    case SingleFiber = 4;
    case MultiFiber = 5;
}
