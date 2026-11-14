<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Jak sonda naposled viděla zařízení (`Monitor_host_Model`).
 */
enum MonitorState: int
{
    case Unknown = 0;
    case Up = 1;
    case Down = 2;
}
