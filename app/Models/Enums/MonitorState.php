<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * How the probe last saw the device (`Monitor_host_Model`).
 */
enum MonitorState: int
{
    case Unknown = 0;
    case Up = 1;
    case Down = 2;
}
