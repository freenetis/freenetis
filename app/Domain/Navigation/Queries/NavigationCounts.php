<?php

declare(strict_types=1);

namespace App\Domain\Navigation\Queries;

use App\Domain\Navigation\NavigationCount;
use App\Models\Enums\TicketState;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Settings\Settings;

/**
 * The numbers beside the menu items, each only for a reader who may open what it counts.
 *
 * A count joins the list when its agenda is ported; the old version's `Frontend_Controller::get_menu_badges()` names them all.
 */
final readonly class NavigationCounts
{
    public function __construct(private Settings $settings) {}

    /** @return list<NavigationCount> */
    public function for(User $user): array
    {
        $counts = [];

        if ($user->can('deleteAny', Member::class)) {
            $counts[] = new NavigationCount('former_members', $this->formerMembersPastTheLimit(), 'danger');
        }

        if ($user->can('viewAny', Member::class)) {
            $counts[] = new NavigationCount(
                'registered_applicants',
                Member::query()->where('type', Member::APPLICANT)->count(),
            );
        }

        // The old version skipped a ticket nobody is the author of; it is counted here.
        if ($user->can('viewAny', Ticket::class)) {
            $unfinished = Ticket::query()->where('state', '!=', TicketState::Done);

            $counts[] = new NavigationCount(
                'my_unfinished_tickets',
                (clone $unfinished)->whereRelation('assignees', 'users.id', $user->id)->count(),
                'danger',
            );
            $counts[] = new NavigationCount('unfinished_tickets', $unfinished->count(), 'danger');
        }

        return $counts;
    }

    /** A former member with no leaving date is not counted, as in the old version. */
    private function formerMembersPastTheLimit(): int
    {
        return Member::query()
            ->where('type', Member::FORMER)
            ->where('leaving_date', '<=', now()->subYears($this->settings->int('member_former_limit_years'))->toDateString())
            ->count();
    }
}
