<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Members\Queries\NewMembers;
use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\Enums\UserKind;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;
use Illuminate\Auth\Access\Response;

/**
 * A permission is asked before the module, so a reader without the right learns nothing about which modules run.
 * What concerns the membership and the money of one affiliation is asked of it (`AffiliationPolicy`).
 */
class MemberPolicy
{
    use AnswersForModules;

    /** Over this many addresses the old version does not offer to redirect them all at once. */
    public const int TOO_MANY_TO_REDIRECT = 1000;

    public function __construct(
        private readonly Modules $modules,
        private readonly Settings $settings,
        private readonly NewMembers $newMembers,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->can('members.view');
    }

    public function view(User $user, Member $member): Response
    {
        if (! $this->allows($user, 'members.view', 'members.view.own', $member)) {
            return Response::deny();
        }

        return $member->trashed() && ! $user->can('members.view_archived') ? Response::denyAsNotFound() : Response::allow();
    }

    /** The history of the member and of what they are to each operator. */
    public function viewHistory(User $user, Member $member): Response
    {
        $answer = $this->view($user, $member);

        return $answer->allowed() && ! $user->can('viewAny', Activity::class) ? Response::deny() : $answer;
    }

    /** Only a refused applicant is archived; who left stays among the members (`AffiliationPolicy::refuseApplicant`). */
    public function viewTrashed(User $user): bool
    {
        return $user->can('members.view') && $user->can('members.view_archived');
    }

    public function restore(User $user, Member $member): Response
    {
        return $this->archived($user, $member, $user->can('members.restore'));
    }

    /** Deletes for good, from the archive only. */
    public function forceDelete(User $user, Member $member): Response
    {
        return $this->archived($user, $member, $user->can('members.delete_permanently'));
    }

    /** To another operator of the tenant; none is to itself. */
    public function createAffiliation(User $user, Member $member): bool
    {
        return ! $member->trashed() && ! $member->isOperator() && $user->can('members.new')
            && $this->newMembers->offeredTo($member) !== [];
    }

    public function create(User $user): bool
    {
        return $user->can('members.new');
    }

    /** The register of businesses is asked while adding a member or editing one. */
    public function lookUpSubject(User $user): bool
    {
        return $user->can('members.new')
            || (($user->can('members.edit') || $user->can('members.edit.own'))
                && ($user->can('members.organization_id.edit') || $user->can('members.organization_id.edit.own')));
    }

    public function createOrganizationIdentifier(User $user): bool
    {
        return $this->create($user) && $user->can('members.organization_id.new');
    }

    public function createVatOrganizationIdentifier(User $user): bool
    {
        return $this->create($user) && $user->can('members.vat_organization_identifier.new');
    }

    /** The old version asks the right to edit it, there being none to a new one. */
    public function createRegistration(User $user): bool
    {
        return $this->create($user) && $user->can('members.registration.edit');
    }

    public function createAccount(User $user): Response
    {
        return $this->behind(Module::Finance, $this->create($user));
    }

    /** Whether the reader deletes members at all; which ones, `delete` says. */
    public function deleteAny(User $user): bool
    {
        return $user->can('members.delete');
    }

    /** A former member is not edited; the old version drops the link. Nor is one the reader has no field to edit of. */
    public function update(User $user, Member $member): bool
    {
        return $this->isEdited($user, $member) && (
            $this->editName($user, $member)
            || $this->editOrganizationIdentifier($user, $member)
            || $this->editVatOrganizationIdentifier($user, $member)
            || $this->editFoundedOn($user, $member)
            || $this->editAddedBy($user, $member)
            || $this->editLocked($user, $member)
            || $this->editAddress($user, $member)
            || $this->editComment($user, $member)
            || $member->affiliations->contains(static fn (Affiliation $affiliation): bool => $user->can('update', $affiliation))
        );
    }

    public function editName(User $user, Member $member): bool
    {
        return $this->isEdited($user, $member) && $this->allows($user, 'members.name.edit', 'members.name.edit.own', $member);
    }

    public function editAddress(User $user, Member $member): bool
    {
        return $this->isEdited($user, $member) && $this->allows($user, 'members.address.edit', 'members.address.edit.own', $member);
    }

    /** Whether the reader edits the address of some member, be it only their own. */
    public function editAnyAddress(User $user): bool
    {
        return ($user->can('members.edit') || $user->can('members.edit.own'))
            && ($user->can('members.address.edit') || $user->can('members.address.edit.own'));
    }

    public function editOrganizationIdentifier(User $user, Member $member): bool
    {
        return $this->isEdited($user, $member)
            && $this->allows($user, 'members.organization_id.edit', 'members.organization_id.edit.own', $member);
    }

    public function editVatOrganizationIdentifier(User $user, Member $member): bool
    {
        return $this->isEdited($user, $member)
            && $this->allows($user, 'members.vat_organization_identifier.edit', 'members.vat_organization_identifier.edit.own', $member);
    }

    /** The old version keeps the association from being locked out. */
    public function editLocked(User $user, Member $member): bool
    {
        return ! $member->isOperator() && $this->isEdited($user, $member)
            && $this->allows($user, 'members.locked.edit', 'members.locked.edit.own', $member);
    }

    /** The catalogue has no `own` right to it. */
    public function editAddedBy(User $user, Member $member): bool
    {
        return $this->isEdited($user, $member) && $user->can('members.user_id.edit');
    }

    public function editAnyAddedBy(User $user): bool
    {
        return ($user->can('members.edit') || $user->can('members.edit.own')) && $user->can('members.user_id.edit');
    }

    public function editComment(User $user, Member $member): bool
    {
        return $this->isEdited($user, $member) && $this->allows($user, 'members.comment.edit', 'members.comment.edit.own', $member);
    }

    /** The association's entrance date in the old version, so behind the same right. */
    public function editFoundedOn(User $user, Member $member): bool
    {
        return $member->isOperator() && $this->isEdited($user, $member)
            && $this->allows($user, 'members.entrance_date.edit', 'members.entrance_date.edit.own', $member);
    }

    /**
     * Only a member who left everyone longer ago than the settings say is deleted; one with no leaving date counts as
     * long gone and so does one affiliated with nobody. An operator never is: its accounts would lose their owner.
     */
    public function delete(User $user, Member $member): bool
    {
        if (! $user->can('members.delete') || $member->isOperator()) {
            return false;
        }

        $limit = now()->subYears($this->settings->int('member_former_limit_years'))->toDateString();

        return $member->affiliations->every(static fn (Affiliation $affiliation): bool => $affiliation->isFormer()
            && ($affiliation->leaving_date === null || $affiliation->leaving_date->toDateString() <= $limit));
    }

    public function viewTickets(User $user, Member $member): Response
    {
        return $this->behind(
            Module::TicketSystem,
            $this->visitsParts($user, $member) && $user->can('ticket_system.ticket.view'),
        );
    }

    /** An applicant has no membership to interrupt, so the old version draws no such grid; nor has one affiliated with nobody. */
    public function viewMembershipInterrupts(User $user, Member $member): Response
    {
        if (! $this->visitsParts($user, $member)) {
            return Response::deny();
        }

        if ($member->affiliations->every(static fn (Affiliation $affiliation): bool => $affiliation->isApplicant())) {
            return Response::denyAsNotFound();
        }

        return $this->behind(Module::MembershipInterrupt, true);
    }

    public function viewIpAddresses(User $user, Member $member): Response
    {
        return $this->behind(Module::Redirection, $this->visitsParts($user, $member));
    }

    public function viewComment(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.comment.view', 'members.comment.view.own', $member);
    }

    /** The association's entrance date in the old version, so behind the same right. */
    public function viewFoundedOn(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.entrance_date.view', 'members.entrance_date.view.own', $member);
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
        return $this->viewAny($user) && $this->modules->enabled(Module::Redirection);
    }

    public function viewAnySequenceNumber(User $user): bool
    {
        return $this->viewAny($user) && $this->settings->bool('member_sequence_numbers_enabled');
    }

    public function viewAnyMembershipInterrupt(User $user): bool
    {
        return $this->viewAny($user) && $this->modules->enabled(Module::MembershipInterrupt);
    }

    public function viewAnyCloud(User $user): bool
    {
        return $this->viewAny($user) && $this->modules->enabled(Module::Networks);
    }

    public function viewOrganizationIdentifier(User $user): bool
    {
        return $user->can('members.organization_id.view');
    }

    public function viewVatOrganizationIdentifier(User $user): bool
    {
        return $user->can('members.vat_organization_identifier.view');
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

    public function createTransfers(User $user): bool
    {
        return $user->can('accounts.transfers.new');
    }

    public function viewAllowedSubnets(User $user, Member $member): Response
    {
        if ($this->isAssociation($member) || $member->isFormer()) {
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
        return ! $member->trashed() && ! $this->isAssociation($member) && $user->can('members.notification_settings.edit');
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
        return ! $member->isFormer() && $this->allows($user, 'users.edit', 'users.edit.own', $member);
    }

    public function editPassword(User $user, Member $member): bool
    {
        return ! $member->isFormer()
            && $this->allows($user, 'users.password.edit', 'users.password.edit.own', $member);
    }

    public function editApplicationPassword(User $user, Member $member): bool
    {
        return ! $member->isFormer() && $this->allows(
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

    private function isEdited(User $user, Member $member): bool
    {
        return ! $member->trashed() && ! $member->isFormer() && $this->allows($user, 'members.edit', 'members.edit.own', $member);
    }

    /** Of an archived member only the base, the people and the history are read. */
    private function visitsParts(User $user, Member $member): bool
    {
        return ! $member->trashed() && $this->allows($user, 'members.view', 'members.view.own', $member);
    }

    private function archived(User $user, Member $member, bool $may): Response
    {
        if (! $may || ! $this->viewTrashed($user)) {
            return Response::deny();
        }

        return $member->trashed() ? Response::allow() : Response::denyAsNotFound();
    }

    /** The organization itself: what it owes to its own members is not offered on it. */
    private function isAssociation(Member $member): bool
    {
        return $member->isOperator() && $member->affiliations->isEmpty();
    }

    private function isMainUser(User $user): bool
    {
        return $user->type === UserKind::MainUser;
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
