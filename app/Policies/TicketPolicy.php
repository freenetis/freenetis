<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Auth\Access\Response;

class TicketPolicy
{
    use AnswersForModules;

    public function __construct(private readonly Modules $modules) {}

    public function viewAny(User $user): Response
    {
        return $this->behind(Module::TicketSystem, $user->can('ticket_system.ticket.view'));
    }

    public function view(User $user, Ticket $ticket): Response
    {
        return $this->behind(Module::TicketSystem, $user->can('ticket_system.ticket.view'));
    }

    public function create(User $user): Response
    {
        return $this->behind(Module::TicketSystem, $user->can('ticket_system.ticket.new'));
    }

    /** One right stands behind editing a ticket, commenting on it and changing its state. */
    public function update(User $user, Ticket $ticket): Response
    {
        return $this->behind(Module::TicketSystem, $user->can('ticket_system.ticket.edit'));
    }
}
