<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Members\VariableSymbols\GenerateSymbol;
use App\Domain\Members\VariableSymbols\SymbolGenerator;
use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use Illuminate\Auth\Access\Response;

/** What concerns a membership with one operator and its money. An `own` right is over what belongs to one's own member. */
class AffiliationPolicy
{
    use AnswersForModules;

    public function __construct(private readonly Modules $modules, private readonly Settings $settings, private readonly GenerateSymbol $symbols) {}

    /** Whether the reader has any field of it to edit. */
    public function update(User $user, Affiliation $affiliation): bool
    {
        return $this->editType($user, $affiliation)
            || $this->editEntranceDate($user, $affiliation)
            || $this->editEntranceFee($user, $affiliation)->allowed()
            || $this->editInstalment($user, $affiliation)->allowed()
            || $this->editRegistration($user, $affiliation);
    }

    /** An applicant becomes a member by being approved, not by a change of the type. */
    public function editType(User $user, Affiliation $affiliation): bool
    {
        return ! $affiliation->isApplicant() && $this->isEdited($user, $affiliation)
            && $this->allows($user, 'members.type.edit', 'members.type.edit.own', $affiliation);
    }

    /** The old version saves the number with the type, whatever right to it the reader has. */
    public function editSequence(User $user, Affiliation $affiliation): bool
    {
        return $this->settings->bool('member_sequence_numbers_enabled') && $this->editType($user, $affiliation);
    }

    /** A number is offered to who edits it and to who approves an applicant with one. */
    public function readNextSequenceNumber(User $user, Affiliation $affiliation): bool
    {
        return $this->settings->bool('member_sequence_numbers_enabled')
            && ($this->editSequence($user, $affiliation) || $this->approveApplicant($user, $affiliation));
    }

    public function editEntranceDate(User $user, Affiliation $affiliation): bool
    {
        return ! $affiliation->isApplicant() && $this->isEdited($user, $affiliation)
            && $this->allows($user, 'members.entrance_date.edit', 'members.entrance_date.edit.own', $affiliation);
    }

    public function editEntranceFee(User $user, Affiliation $affiliation): Response
    {
        return $this->behind(Module::Finance, $this->isEdited($user, $affiliation)
            && $this->allows($user, 'members.en_fee.edit', 'members.en_fee.edit.own', $affiliation));
    }

    public function editInstalment(User $user, Affiliation $affiliation): Response
    {
        return $this->behind(Module::Finance, $this->isEdited($user, $affiliation)
            && $this->allows($user, 'members.debit.edit', 'members.debit.edit.own', $affiliation));
    }

    public function editRegistration(User $user, Affiliation $affiliation): bool
    {
        return $this->isEdited($user, $affiliation)
            && $this->allows($user, 'members.registration.edit', 'members.registration.edit.own', $affiliation);
    }

    public function viewAccount(User $user, Affiliation $affiliation): Response
    {
        return $this->behind(Module::Finance, $this->allows($user, 'members.view', 'members.view.own', $affiliation));
    }

    /** Asked by the listing of the whole audit log; the page of the member asks the member (`MemberPolicy`). */
    public function viewHistory(User $user, Affiliation $affiliation): bool
    {
        return $this->allows($user, 'members.view', 'members.view.own', $affiliation) && $user->can('viewAny', Activity::class);
    }

    public function viewEntranceDate(User $user, Affiliation $affiliation): bool
    {
        return $this->allows($user, 'members.entrance_date.view', 'members.entrance_date.view.own', $affiliation);
    }

    public function viewLeavingDate(User $user, Affiliation $affiliation): bool
    {
        return $this->allows($user, 'members.leaving_date.view', 'members.leaving_date.view.own', $affiliation);
    }

    /** The application is for a membership, and a customer has a contract instead. */
    public function viewRegistrationExport(User $user, Affiliation $affiliation): bool
    {
        return ! $affiliation->isCustomer()
            && $this->allows($user, 'members.registration_export.view', 'members.registration_export.view.own', $affiliation);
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

    /** Who filed no application is approved only where the settings let them be. */
    public function approveApplicant(User $user, Affiliation $affiliation): bool
    {
        return $affiliation->isApplicant()
            && ($affiliation->registration || $this->settings->bool('self_registration_enable_approval_without_registration'))
            && $this->approves($user);
    }

    /** Several at once get their symbols generated, so there has to be a generator where the tenant keeps money. */
    public function approveSeveral(User $user): bool
    {
        return $this->approves($user)
            && $user->can('variable_symbols.edit')
            && $user->can('members.qos_ceil.edit')
            && $user->can('members.qos_rate.edit')
            && (! $this->modules->enabled(Module::Finance) || $this->symbols->generator() instanceof SymbolGenerator);
    }

    public function approveAmongOthers(User $user, Affiliation $affiliation): bool
    {
        return $this->approveApplicant($user, $affiliation) && $this->approveSeveral($user);
    }

    public function assignSymbol(User $user, Affiliation $affiliation): Response
    {
        return $this->behind(Module::Finance, $this->allows($user, 'variable_symbols.edit', 'variable_symbols.edit.own', $affiliation));
    }

    /** The payment for the time before the membership is a transfer. */
    public function chargeAdditionalPayment(User $user, Affiliation $affiliation): Response
    {
        return $this->behind(Module::Finance, $this->approveApplicant($user, $affiliation)
            && $this->settings->bool('self_registration_enable_additional_payment'));
    }

    public function refuseApplicant(User $user, Affiliation $affiliation): bool
    {
        return $affiliation->isApplicant() && $user->can('members.delete');
    }

    /** Whether several memberships are marked at once as with or without an application, a former one too. */
    public function markRegistration(User $user, Affiliation $affiliation): bool
    {
        return $user->can('members.registration.edit');
    }

    /** What a former member comes back as; without the right it is the default type. */
    public function chooseRestoredType(User $user, Affiliation $affiliation): bool
    {
        return $affiliation->isFormer() && $this->restoreMembership($user, $affiliation)
            && $this->allows($user, 'members.type.edit', 'members.type.edit.own', $affiliation);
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

    private function approves(User $user): bool
    {
        return $user->can('members.edit')
            && $user->can('members.new')
            && $user->can('members.entrance_date.edit')
            && $user->can('accounts.transfers.new');
    }

    private function isEdited(User $user, Affiliation $affiliation): bool
    {
        return ! $affiliation->isFormer() && $this->mayEdit($user, $affiliation);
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
