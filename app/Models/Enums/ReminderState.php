<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Stav upomínky k tiketu (`Tickets_reminder_Model`).
 */
enum ReminderState: int
{
    case Pending = 1;
    case Done = 2;
    case Error = 3;
}
