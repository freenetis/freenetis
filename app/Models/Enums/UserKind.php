<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Hlavní uživatel člena, nebo další (`User_Model`).
 */
enum UserKind: int
{
    case MainUser = 1;
    case Other = 2;
}
