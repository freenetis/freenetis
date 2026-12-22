<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MembershipInterrupt;
use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Auth\Access\Response;

/** Adding an interrupt is asked of the affiliation ({@see AffiliationPolicy::newMembershipInterrupt()}). */
class MembershipInterruptPolicy
{
    use AnswersForModules;

    public function __construct(private readonly Modules $modules) {}

    public function update(User $user, MembershipInterrupt $interrupt): Response
    {
        $allowed = $user->can('members.membership_interrupts.edit')
            || ($user->can('members.membership_interrupts.edit.own') && $interrupt->affiliation?->member_id === $user->member_id);

        return $this->behind(Module::MembershipInterrupt, $allowed);
    }

    /** Asked without the member by the old version, so an `own` right does not unlock it. */
    public function delete(User $user, MembershipInterrupt $interrupt): Response
    {
        return $this->behind(Module::MembershipInterrupt, $user->can('members.membership_interrupts.delete'));
    }
}
