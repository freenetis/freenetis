<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Members\Events\MembershipEnded;
use App\Domain\Members\Queries\MembersDevices;
use App\Models\Affiliation;
use App\Models\Member;
use Carbon\CarbonImmutable;

/**
 * The affiliation is over. Whoever is nobody's member any more does not log in, and loses their devices once the
 * settings say so. Runs in the transaction of its caller, over what {@see LockMembership} locked.
 */
final readonly class CloseMembership
{
    public function __construct(private MembersDevices $devices, private RemoveDevices $remove, private LockOut $lock) {}

    public function handle(Member $member, Affiliation $affiliation, CarbonImmutable $today): void
    {
        $affiliation->type = Affiliation::FORMER;
        $affiliation->save();
        MembershipEnded::dispatch($affiliation);

        if (! $member->isFormer()) {
            return;
        }

        $this->lock->handle($member);

        if ($this->devices->areDue($member, $today)) {
            $this->remove->handle($member, (string) __('memberships.devices_note'));
        }
    }
}
