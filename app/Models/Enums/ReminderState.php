<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * State of a ticket reminder (`Tickets_reminder_Model`).
 */
enum ReminderState: int
{
    case Pending = 1;
    case Done = 2;
    case Error = 3;
}
