<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Affiliation;
use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Auth\Access\Response;

/** What concerns a membership with one operator and its money. An `own` right is over what belongs to one's own member. */
class AffiliationPolicy
{
    use AnswersForModules;

    public function __construct(private readonly Modules $modules) {}

    public function viewAccount(User $user, Affiliation $affiliation): Response
    {
        return $this->behind(Module::Finance, $this->allows($user, 'members.view', 'members.view.own', $affiliation));
    }

    public function viewEntranceDate(User $user, Affiliation $affiliation): bool
    {
        return $this->allows($user, 'members.entrance_date.view', 'members.entrance_date.view.own', $affiliation);
    }

    public function viewLeavingDate(User $user, Affiliation $affiliation): bool
    {
        return $this->allows($user, 'members.leaving_date.view', 'members.leaving_date.view.own', $affiliation);
    }

    public function viewMembershipTransfers(User $user, Affiliation $affiliation): bool
    {
        return $this->allows(
            $user,
            'membership_transfers.membership_transfer.view',
            'membership_transfers.membership_transfer.view.own',
            $affiliation,
        );
    }

    /** The transfers of a member are those of their credit account, so without one there is nothing to open. */
    public function viewTransfers(User $user, Affiliation $affiliation): Response
    {
        $allowed = $this->allows($user, 'accounts.transfers.view', 'accounts.transfers.view.own', $affiliation);

        if ($allowed && ! $this->hasCreditAccount($affiliation)) {
            return Response::deny();
        }

        return $this->behind(Module::Finance, $allowed);
    }

    /** The calculator reckons with the transfers of the account, and an applicant pays no fees to reckon with. */
    public function usePaymentCalculator(User $user, Affiliation $affiliation): Response
    {
        if ($affiliation->isApplicant()) {
            return Response::deny();
        }

        return $this->viewTransfers($user, $affiliation);
    }

    /** A comment on the financial state is added by whoever may read the member's comment. */
    public function createAccountComment(User $user, Affiliation $affiliation): Response
    {
        $allowed = $this->allows($user, 'members.comment.view', 'members.comment.view.own', $affiliation);

        if ($allowed && ! $this->hasCreditAccount($affiliation)) {
            return Response::deny();
        }

        return $this->behind(Module::Finance, $allowed);
    }

    public function viewFees(User $user, Affiliation $affiliation): Response
    {
        return $this->behind(
            Module::Finance,
            $this->allows($user, 'members.fees.view', 'members.fees.view.own', $affiliation),
        );
    }

    public function manageVariableSymbols(User $user, Affiliation $affiliation): bool
    {
        return $this->allows($user, 'variable_symbols.view', 'variable_symbols.view.own', $affiliation);
    }

    /** Not while an interrupt is already set to end the membership when it ends. */
    public function endMembership(User $user, Affiliation $affiliation): bool
    {
        return ! $affiliation->isApplicant()
            && ! $affiliation->isFormer()
            && $user->can('members.edit')
            && $affiliation->runningInterrupts->every(
                static fn (object $interrupt): bool => ! $interrupt->end_after_interrupt_end,
            );
    }

    /** The old action accepts `members.edit.own` on one's own member, so this does too. */
    public function restoreMembership(User $user, Affiliation $affiliation): bool
    {
        return ! $affiliation->isApplicant()
            && $affiliation->leaving_date !== null
            && $this->mayEdit($user, $affiliation);
    }

    public function newMembershipTransfer(User $user, Affiliation $affiliation): bool
    {
        return $this->mayBeTransferred($affiliation)
            && $affiliation->outgoingMembershipTransfers->isEmpty()
            && $this->allows(
                $user,
                'membership_transfers.membership_transfer.new',
                'membership_transfers.membership_transfer.new.own',
                $affiliation,
            );
    }

    public function editMembershipTransfer(User $user, Affiliation $affiliation): bool
    {
        return $this->mayBeTransferred($affiliation)
            && $affiliation->outgoingMembershipTransfers->isNotEmpty()
            && $this->allows(
                $user,
                'membership_transfers.membership_transfer.edit',
                'membership_transfers.membership_transfer.edit.own',
                $affiliation,
            );
    }

    public function deleteMembershipTransfer(User $user, Affiliation $affiliation): bool
    {
        return $this->mayBeTransferred($affiliation)
            && $affiliation->outgoingMembershipTransfers->isNotEmpty()
            && $this->allows(
                $user,
                'membership_transfers.membership_transfer.delete',
                'membership_transfers.membership_transfer.delete.own',
                $affiliation,
            );
    }

    /** Only an applicant who filed the application is approved. */
    public function approveApplicant(User $user, Affiliation $affiliation): bool
    {
        return $affiliation->isApplicant()
            && (bool) $affiliation->registration
            && $this->mayEdit($user, $affiliation);
    }

    public function newMembershipInterrupt(User $user, Affiliation $affiliation): Response
    {
        return $this->behind(Module::MembershipInterrupt, $this->allows(
            $user,
            'members.membership_interrupts.new',
            'members.membership_interrupts.new.own',
            $affiliation,
        ));
    }

    private function mayEdit(User $user, Affiliation $affiliation): bool
    {
        return $this->allows($user, 'members.edit', 'members.edit.own', $affiliation);
    }

    private function hasCreditAccount(Affiliation $affiliation): bool
    {
        return $affiliation->relationLoaded('creditAccount')
            ? $affiliation->creditAccount !== null
            : $affiliation->creditAccount()->exists();
    }

    /** A former member without a debt; one with no credit account has none either. */
    private function mayBeTransferred(Affiliation $affiliation): bool
    {
        if (! $affiliation->isFormer()) {
            return false;
        }

        $balance = $affiliation->relationLoaded('creditAccount')
            ? $affiliation->creditAccount?->balance
            : $affiliation->creditAccount()->value('balance');

        return ! is_numeric($balance) || (float) $balance >= 0.0;
    }

    /** Both names are written out at the call so the catalogue test can check them. */
    private function allows(User $user, string $all, string $own, Affiliation $affiliation): bool
    {
        if ($user->can($all)) {
            return true;
        }

        return $user->can($own) && $affiliation->member_id === $user->member_id;
    }
}
