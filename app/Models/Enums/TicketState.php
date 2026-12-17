<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * The state of a ticket (`Ticket_Model`).
 */
enum TicketState: int implements Labelled
{
    case New = 1;
    case Planned = 2;
    case InProgress = 3;
    case Done = 4;
    case ForInvoicing = 5;
    case Agreed = 6;
    case MakeContract = 7;
    case Waiting = 8;

    public function label(): string
    {
        return (string) __('tickets.states.'.match ($this) {
            self::New => 'new',
            self::Planned => 'planned',
            self::InProgress => 'in_progress',
            self::Done => 'done',
            self::ForInvoicing => 'for_invoicing',
            self::Agreed => 'agreed',
            self::MakeContract => 'make_contract',
            self::Waiting => 'waiting',
        });
    }

    public function tone(): ?string
    {
        return match ($this) {
            self::New => null,
            self::InProgress => 'danger',
            self::Waiting => 'warning',
            self::Done => 'success',
            default => 'info',
        };
    }
}
