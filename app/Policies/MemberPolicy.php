<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Enums\UserKind;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use Illuminate\Auth\Access\Response;

/** A permission is asked before the module, so a reader without the right learns nothing about which modules run. */
class MemberPolicy
{
    use AnswersForModules;

    /** Over this many addresses the old version does not offer to redirect them all at once. */
    public const int TOO_MANY_TO_REDIRECT = 1000;

    public function __construct(
        private readonly Modules $modules,
        private readonly Settings $settings,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->can('members.view');
    }

    public function view(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.view', 'members.view.own', $member);
    }

    public function create(User $user): bool
    {
        return $user->can('members.new');
    }

    /** Whether the reader deletes members at all; which ones, `delete` says. */
    public function deleteAny(User $user): bool
    {
        return $user->can('members.delete');
    }

    /** A former member is not edited; the old version drops the link. */
    public function update(User $user, Member $member): bool
    {
        return ! $this->isFormer($member) && $this->mayEdit($user, $member);
    }

    /** Only a former member who left longer ago than the settings say is deleted; one with no leaving date counts as long gone. */
    public function delete(User $user, Member $member): bool
    {
        if (! $user->can('members.delete') || ! $this->isFormer($member)) {
            return false;
        }

        $limit = now()->subYears($this->settings->int('member_former_limit_years'))->toDateString();

        return $member->leaving_date === null || $member->leaving_date->toDateString() <= $limit;
    }

    public function viewTickets(User $user, Member $member): Response
    {
        return $this->behind(
            Module::TicketSystem,
            $this->view($user, $member) && $user->can('ticket_system.ticket.view'),
        );
    }

    /** An applicant has no membership to interrupt, so the old version draws no such grid. */
    public function viewMembershipInterrupts(User $user, Member $member): Response
    {
        if (! $this->view($user, $member)) {
            return Response::deny();
        }

        if ($member->type === Member::APPLICANT) {
            return Response::denyAsNotFound();
        }

        return $this->behind(Module::MembershipInterrupt, true);
    }

    public function viewIpAddresses(User $user, Member $member): Response
    {
        return $this->behind(Module::Redirection, $this->view($user, $member));
    }

    /** The association pays nothing, so it has no account to show. */
    public function viewAccount(User $user, Member $member): Response
    {
        if (! $this->view($user, $member)) {
            return Response::deny();
        }

        if ($this->isAssociation($member)) {
            return Response::denyAsNotFound();
        }

        return $this->behind(Module::Finance, true);
    }

    public function viewEntranceDate(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.entrance_date.view', 'members.entrance_date.view.own', $member);
    }

    public function viewLeavingDate(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.leaving_date.view', 'members.leaving_date.view.own', $member);
    }

    public function viewComment(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.comment.view', 'members.comment.view.own', $member);
    }

    /** In a listing the field shows for every member, so the right to see only one's own does not open it. */
    public function viewAnyEntranceDate(User $user): bool
    {
        return $user->can('members.entrance_date.view');
    }

    public function viewAnyLeavingDate(User $user): bool
    {
        return $user->can('members.leaving_date.view');
    }

    public function viewAnyComment(User $user): bool
    {
        return $user->can('members.comment.view');
    }

    /** What the listing of all members shows only where the installation runs it. */
    public function viewAnyBalance(User $user): Response
    {
        return $this->behind(Module::Finance, $this->viewAny($user));
    }

    public function viewAnyWhitelistState(User $user): Response
    {
        return $this->behind(Module::Notification, $this->viewAny($user));
    }

    public function viewAnyRedirection(User $user): bool
    {
        return $this->viewAny($user) && $this->settings->bool('redirection_enabled');
    }

    public function viewAnySequenceNumber(User $user): bool
    {
        return $this->viewAny($user) && $this->settings->bool('member_sequence_numbers_enabled');
    }

    public function viewAnyMembershipInterrupt(User $user): bool
    {
        return $this->viewAny($user) && $this->settings->bool('membership_interrupt_enabled');
    }

    public function viewAnyCloud(User $user): bool
    {
        return $this->viewAny($user) && $this->settings->bool('networks_enabled');
    }

    public function viewOrganizationIdentifier(User $user): bool
    {
        return $user->can('members.organization_id.view');
    }

    public function viewVatOrganizationIdentifier(User $user): bool
    {
        return $user->can('members.vat_organization_identifier.view');
    }

    public function viewMembershipTransfers(User $user, Member $member): bool
    {
        return $this->allows(
            $user,
            'membership_transfers.membership_transfer.view',
            'membership_transfers.membership_transfer.view.own',
            $member,
        );
    }

    /** Asked with the member whose page it is, not with the user who owns the password. */
    public function viewApplicationPassword(User $user, Member $member): bool
    {
        return $this->allows(
            $user,
            'users.application_password.view',
            'users.application_password.view.own',
            $member,
        );
    }

    public function viewUserComment(User $user, Member $member): bool
    {
        return $this->allows($user, 'users.comment.view', 'users.comment.view.own', $member);
    }

    /** The transfers of a member are those of their credit account, so without one there is nothing to open. */
    public function viewTransfers(User $user, Member $member): Response
    {
        $allowed = $this->allows($user, 'accounts.transfers.view', 'accounts.transfers.view.own', $member);

        if ($allowed && ! $this->hasCreditAccount($member)) {
            return Response::deny();
        }

        return $this->behind(Module::Finance, $allowed);
    }

    /** The calculator reckons with the transfers of the account, and an applicant pays no fees to reckon with. */
    public function usePaymentCalculator(User $user, Member $member): Response
    {
        if ($member->type === Member::APPLICANT) {
            return Response::deny();
        }

        return $this->viewTransfers($user, $member);
    }

    /** A comment on the financial state is added by whoever may read the member's comment. */
    public function createAccountComment(User $user, Member $member): Response
    {
        $allowed = $this->viewComment($user, $member);

        if ($allowed && ! $this->hasCreditAccount($member)) {
            return Response::deny();
        }

        return $this->behind(Module::Finance, $allowed);
    }

    public function viewFees(User $user, Member $member): Response
    {
        return $this->behind(
            Module::Finance,
            $this->allows($user, 'members.fees.view', 'members.fees.view.own', $member),
        );
    }

    public function createTransfers(User $user): bool
    {
        return $user->can('accounts.transfers.new');
    }

    public function manageVariableSymbols(User $user, Member $member): bool
    {
        return $this->allows($user, 'variable_symbols.view', 'variable_symbols.view.own', $member);
    }

    public function viewAllowedSubnets(User $user, Member $member): Response
    {
        if ($this->isAssociation($member) || $this->isFormer($member)) {
            return Response::deny();
        }

        return $this->behind(Module::AllowedSubnets, $this->allows(
            $user,
            'allowed_subnets.allowed_subnet.view',
            'allowed_subnets.allowed_subnet.view.own',
            $member,
        ));
    }

    /** Asked without the member, so an `own` right does not unlock it even on one's own page. */
    public function createNotification(User $user, Member $member): Response
    {
        return $this->behind(
            Module::Notification,
            ! $this->isAssociation($member) && $user->can('notifications.member.new'),
        );
    }

    public function viewWhitelists(User $user, Member $member): Response
    {
        return $this->behind(
            Module::Notification,
            ! $this->isAssociation($member) && $user->can('members_whitelists.whitelist.view'),
        );
    }

    public function exportContacts(User $user, Member $member): bool
    {
        return ! $this->isAssociation($member) && $user->can('members.view');
    }

    public function viewRegistrationExport(User $user, Member $member): bool
    {
        return ! $this->isAssociation($member) && $this->allows(
            $user,
            'members.registration_export.view',
            'members.registration_export.view.own',
            $member,
        );
    }

    /** The catalogue has no `members.notification_settings.edit.own`, so there is no `own` branch. */
    public function editNotificationSettings(User $user, Member $member): bool
    {
        return ! $this->isAssociation($member) && $user->can('members.notification_settings.edit');
    }

    /** Not while an interrupt is already set to end the membership when it ends. */
    public function endMembership(User $user, Member $member): bool
    {
        return $this->hasMembership($member)
            && ! $this->isFormer($member)
            && $user->can('members.edit')
            && $member->runningInterrupts->every(
                static fn (object $interrupt): bool => ! $interrupt->end_after_interrupt_end,
            );
    }

    /** The old action accepts `members.edit.own` on one's own member, so this does too. */
    public function restoreMembership(User $user, Member $member): bool
    {
        return $this->hasMembership($member)
            && $member->leaving_date !== null
            && $this->mayEdit($user, $member);
    }

    public function newMembershipTransfer(User $user, Member $member): bool
    {
        return $this->mayBeTransferred($member)
            && $member->outgoingMembershipTransfers->isEmpty()
            && $this->allows(
                $user,
                'membership_transfers.membership_transfer.new',
                'membership_transfers.membership_transfer.new.own',
                $member,
            );
    }

    public function editMembershipTransfer(User $user, Member $member): bool
    {
        return $this->mayBeTransferred($member)
            && $member->outgoingMembershipTransfers->isNotEmpty()
            && $this->allows(
                $user,
                'membership_transfers.membership_transfer.edit',
                'membership_transfers.membership_transfer.edit.own',
                $member,
            );
    }

    public function deleteMembershipTransfer(User $user, Member $member): bool
    {
        return $this->mayBeTransferred($member)
            && $member->outgoingMembershipTransfers->isNotEmpty()
            && $this->allows(
                $user,
                'membership_transfers.membership_transfer.delete',
                'membership_transfers.membership_transfer.delete.own',
                $member,
            );
    }

    /** Only an applicant who filed the application is approved. */
    public function approveApplicant(User $user, Member $member): bool
    {
        return $member->type === Member::APPLICANT
            && ! $this->isAssociation($member)
            && (bool) $member->registration
            && $this->mayEdit($user, $member);
    }

    public function newMembershipInterrupt(User $user, Member $member): Response
    {
        return $this->behind(Module::MembershipInterrupt, $this->allows(
            $user,
            'members.membership_interrupts.new',
            'members.membership_interrupts.new.own',
            $member,
        ));
    }

    public function viewUsers(User $user, Member $member): bool
    {
        return $this->allows($user, 'users.view', 'users.view.own', $member);
    }

    /** The plain right, or the right over one's own member held by a main user. */
    public function createUsers(User $user, Member $member): bool
    {
        return $user->can('users.new')
            || ($this->isMainUser($user) && $this->allows($user, 'users.new', 'users.new.own', $member));
    }

    /** The same double rule as adding one. */
    public function editUsers(User $user, Member $member): bool
    {
        return $user->can('users.edit')
            || ($this->isMainUser($user) && $this->allows($user, 'users.edit', 'users.edit.own', $member));
    }

    public function deleteUsers(User $user, Member $member): bool
    {
        return $this->allows($user, 'users.delete', 'users.delete.own', $member);
    }

    /** The card of the main user offers editing by the plain pair, and not for a former member. */
    public function editMainUser(User $user, Member $member): bool
    {
        return ! $this->isFormer($member) && $this->allows($user, 'users.edit', 'users.edit.own', $member);
    }

    public function editPassword(User $user, Member $member): bool
    {
        return ! $this->isFormer($member)
            && $this->allows($user, 'users.password.edit', 'users.password.edit.own', $member);
    }

    public function editApplicationPassword(User $user, Member $member): bool
    {
        return ! $this->isFormer($member) && $this->allows(
            $user,
            'users.application_password.edit',
            'users.application_password.edit.own',
            $member,
        );
    }

    /** Favourite pages are one's own: only the member's main user sees the link to theirs. */
    public function viewFavouritePages(User $user, Member $member): bool
    {
        return $member->mainUser instanceof User && $member->mainUser->id === $user->id;
    }

    public function viewDevices(User $user, Member $member): Response
    {
        return $this->behind(
            Module::Networks,
            $this->allows($user, 'devices.view', 'devices.view.own', $member),
        );
    }

    public function viewConnectionRequests(User $user, Member $member): Response
    {
        return $this->behind(Module::ConnectionRequest, $this->allows(
            $user,
            'connection_requests.request.view',
            'connection_requests.request.view.own',
            $member,
        ));
    }

    /** The association has no works; the works module itself stands on approval. */
    public function viewWorks(User $user, Member $member): Response
    {
        $allowed = ! $this->isAssociation($member)
            && $this->allows($user, 'works.work.view', 'works.work.view.own', $member);

        return $this->behind(Module::Works, $allowed);
    }

    public function editWorks(User $user, Member $member): Response
    {
        return $this->behind(
            Module::Works,
            $this->allows($user, 'works.work.edit', 'works.work.edit.own', $member),
        );
    }

    public function viewRequests(User $user, Member $member): Response
    {
        $allowed = ! $this->isAssociation($member)
            && $this->allows($user, 'requests.request.view', 'requests.request.view.own', $member);

        return $this->behind(Module::Approval, $allowed);
    }

    /** Redirecting every address of the member at once, offered only below the limit. */
    public function activateRedirection(User $user, Member $member): Response
    {
        $allowed = $user->can('redirect.new')
            && IpAddress::query()->ofMember($member)->count() < $this->tooManyToRedirect();

        return $this->behind(Module::Redirection, $allowed);
    }

    protected function tooManyToRedirect(): int
    {
        return self::TOO_MANY_TO_REDIRECT;
    }

    private function mayEdit(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.edit', 'members.edit.own', $member);
    }

    private function isFormer(Member $member): bool
    {
        return $member->type === Member::FORMER;
    }

    private function isAssociation(Member $member): bool
    {
        return $member->id === Member::ASSOCIATION;
    }

    private function hasCreditAccount(Member $member): bool
    {
        if ($this->isAssociation($member)) {
            return false;
        }

        return $member->relationLoaded('creditAccount')
            ? $member->creditAccount !== null
            : $member->creditAccount()->exists();
    }

    private function isMainUser(User $user): bool
    {
        return $user->type === UserKind::MainUser;
    }

    /** Neither the association nor an applicant has a membership to end, restore or transfer. */
    private function hasMembership(Member $member): bool
    {
        return ! $this->isAssociation($member) && $member->type !== Member::APPLICANT;
    }

    /** A member with no credit account has no debt either. */
    private function mayBeTransferred(Member $member): bool
    {
        if (! $this->hasMembership($member) || ! $this->isFormer($member)) {
            return false;
        }

        $balance = $member->relationLoaded('creditAccount')
            ? $member->creditAccount?->balance
            : $member->creditAccount()->value('balance');

        return ! is_numeric($balance) || (float) $balance >= 0.0;
    }

    /** Both names are written out at the call so the catalogue test can check them. */
    private function allows(User $user, string $all, string $own, Member $member): bool
    {
        if ($user->can($all)) {
            return true;
        }

        return $user->can($own) && $member->id === $user->member_id;
    }
}
