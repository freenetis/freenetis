<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Exceptions\Conflict;
use App\Models\Affiliation;
use App\Models\Member;

/** The member and then the affiliation, locked and read anew: two changes of one membership wait for each other. */
final class LockMembership
{
    /** @return array{Member, Affiliation} the member with every affiliation of theirs loaded */
    public function handle(Affiliation $affiliation): array
    {
        $member = Member::query()->lockForUpdate()->find($affiliation->member_id) ?? throw new Conflict((string) __('memberships.messages.gone'));
        $member->load(['operator', 'affiliations' => static fn ($affiliations) => $affiliations->orderBy('id')->lockForUpdate()]);
        $locked = $member->affiliations->find($affiliation->id);

        return $locked instanceof Affiliation ? [$member, $locked] : throw new Conflict((string) __('memberships.messages.gone'));
    }
}
