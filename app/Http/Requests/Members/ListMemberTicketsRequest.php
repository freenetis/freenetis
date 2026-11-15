<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Support\Modules\Module;
use App\Support\Modules\Modules;

/**
 * The tickets of a member.
 *
 * Unlike the other listings of the page this one asks for a right of its
 * own as well: the old version hides the whole block without
 * `Ticket_Controller × ticket × view` (`members.php:1680`).
 */
final class ListMemberTicketsRequest extends MemberListingRequest
{
    protected function available(): bool
    {
        return app(Modules::class)->enabled(Module::TicketSystem)
            && $this->user()?->can('ticket_system.ticket.view') === true;
    }
}
