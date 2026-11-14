<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Stav tiketu (`Ticket_Model`).
 */
enum TicketState: int
{
    case New = 1;
    case Planned = 2;
    case InProgress = 3;
    case Done = 4;
    case ForInvoicing = 5;
    case Agreed = 6;
    case MakeContract = 7;
    case Waiting = 8;
}
