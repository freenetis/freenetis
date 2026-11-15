<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Member;
use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use App\Support\Settings\Settings;

/**
 * What a reader may do on a member's page.
 *
 * The old version decided this by building the links themselves, some forty
 * of them, each behind a permission and often a module as well
 * (`Members_Controller::show`). The addresses are the page's now, so what
 * travels is the decision — and all of it, because a page that can only
 * answer half the questions has to guess the rest.
 *
 * Permissions cost nothing: the reader's are loaded once per request and
 * every answer is a lookup in that set. Settings and modules are read
 * through a singleton that loads the table once, so by the time a page
 * gets here somebody has already paid for it. The one thing that can
 * reach the database on its own is the balance a membership transfer
 * waits on, and only when the controller did not already load the
 * account.
 */
final readonly class MemberAbilities
{
    public function __construct(
        private Settings $settings,
        private Modules $modules,
    ) {}

    /** @return array<string, bool> */
    public function of(User $reader, Member $member): array
    {
        $former = $member->type === Member::FORMER;
        $association = $member->id === Member::ASSOCIATION;

        return [
            // A former member is not edited; the old version drops the link
            // rather than refusing the form (`members.php:2043`).
            'update' => ! $former && $reader->can('update', $member),
            'manage_variable_symbols' => $reader->can('manageVariableSymbols', $member),
            'view_application_password' => $reader->can('viewApplicationPassword', $member),
            'add_transfers' => $reader->can('accounts.transfers.new'),
            'view_users' => $reader->can('users.view'),
            ...$this->finance($reader, $member, $association),
            ...$this->memberOnly($reader, $member, $former, $association),
            ...$this->membership($reader, $member, $former, $association),
        ];
    }

    /** @return array<string, bool> */
    private function finance(User $reader, Member $member, bool $association): array
    {
        $finance = $this->modules->enabled(Module::Finance);

        // The transfers of a member are the transfers of their credit
        // account, so with no account there is nothing to look at and the
        // page would be offered a link it cannot address. The relation is
        // asked of what the controller loaded, which it does exactly when
        // an account could be there — nothing here starts a query.
        $account = $member->relationLoaded('creditAccount') ? $member->creditAccount : null;

        return [
            'view_transfers' => $finance && ! $association && $account !== null
                && $reader->can('viewTransfers', $member),
            'view_fees' => $finance && $reader->can('viewFees', $member),
        ];
    }

    /** @return array<string, bool> */
    private function memberOnly(User $reader, Member $member, bool $former, bool $association): array
    {
        $notification = $this->modules->enabled(Module::Notification);

        return [
            'view_allowed_subnets' => ! $association && ! $former
                && $this->modules->enabled(Module::AllowedSubnets)
                && $reader->can('viewAllowedSubnets', $member),
            // These two are asked without the member, so an `own` right does
            // not unlock them even on one's own page (`members.php:2109`).
            'new_notification' => ! $association && $notification && $reader->can('notifications.member.new'),
            'view_whitelists' => ! $association && $notification
                && $reader->can('members_whitelists.whitelist.view'),
            'export_contacts' => ! $association && $reader->can('members.view'),
            'view_registration_export' => ! $association && $reader->can('viewRegistrationExport', $member),
            // `members.notification_settings.edit.own` is not in the
            // catalogue, so there is no `own` branch to write.
            'edit_notification_settings' => ! $association
                && $reader->can('members.notification_settings.edit'),
        ];
    }

    /**
     * Ending, restoring and transferring a membership.
     *
     * A membership transfer is offered to a former member **without debt**,
     * and a member with no credit account has no debt either — the old
     * version reads the balance straight from the account and answers zero
     * when there is none (`models/member.php:1546`), without asking whether
     * the finance module is on.
     *
     * @return array<string, bool>
     */
    private function membership(User $reader, Member $member, bool $former, bool $association): array
    {
        $applicant = $member->type === Member::APPLICANT;
        $membership = ! $association && ! $applicant;
        $mayTransfer = $membership && $former && $this->withoutDebt($member);
        $transferred = $member->outgoingMembershipTransfers->isNotEmpty();

        return [
            'end_membership' => $membership && ! $former
                && $reader->can('members.edit')
                && $member->runningInterrupts->every(
                    static fn (object $interrupt): bool => ! $interrupt->end_after_interrupt_end,
                ),
            // The old version offers this twice and differently: as a link
            // for a former member (`members.php:2187`) and as an icon
            // beside the leaving date for one who is not
            // (`views/members/show.php:63`), where it asks for no right at
            // all and the action then refuses. One right for one action,
            // and the page puts it where it belongs by `is_former`.
            //
            // The right is the one the **action** asks
            // (`members.php:3895`), which accepts `members.edit.own` on
            // one's own member — so a reader who can in fact restore their
            // own membership is offered it. The old link asks for the
            // global right and the old icon asks for nothing, so neither
            // of them matches what happens on the click.
            'restore_membership' => $membership && $member->leaving_date !== null
                && $reader->can('update', $member),
            'new_membership_transfer' => $mayTransfer && ! $transferred
                && $reader->can('newMembershipTransfer', $member),
            'edit_membership_transfer' => $mayTransfer && $transferred
                && $reader->can('editMembershipTransfer', $member),
            'delete_membership_transfer' => $mayTransfer && $transferred
                && $reader->can('deleteMembershipTransfer', $member),
            ...$this->applying($reader, $member, $applicant, $association),
        ];
    }

    /**
     * Approving an applicant who filed the application.
     *
     * The old version also lets a setting of the self-registration module
     * stand in for the application; that module is dropped (chapter 8,
     * O5) and the setting with it, so what is left is the application
     * itself — the same half the applicants' listing keeps.
     *
     * @return array<string, bool>
     */
    private function applying(User $reader, Member $member, bool $applicant, bool $association): array
    {
        return [
            'approve_applicant' => $applicant && ! $association
                && (bool) $member->registration
                && $reader->can('update', $member),
        ];
    }

    private function withoutDebt(Member $member): bool
    {
        // Asked without the finance module, the way the old version asks
        // it, so the account may not be among what the controller loaded
        // — then, and only then, this goes to the database.
        $balance = $member->relationLoaded('creditAccount')
            ? $member->creditAccount?->balance
            : $member->creditAccount()->value('balance');

        return ! is_numeric($balance) || (float) $balance >= 0.0;
    }

    /**
     * What a reader may do with the member's own user.
     *
     * The rights are asked with the **member**, the way the old version
     * asks them on this page (`members.php:2280-2330`): a reader holding
     * only an `own` right is looking at their own member.
     *
     * @return array<string, bool>
     */
    public function forUser(User $reader, Member $member, User $owner): array
    {
        $former = $member->type === Member::FORMER;
        $approval = $this->modules->enabled(Module::Approval) && $member->id !== Member::ASSOCIATION;
        $works = $approval && $this->modules->enabled(Module::Works) && $reader->can('viewWorks', $member);

        return [
            'view' => $reader->can('viewUsers', $member),
            'edit' => ! $former && $reader->can('editUsers', $member),
            'view_devices' => $this->settings->bool('networks_enabled') && $reader->can('viewDevices', $member),
            'view_connection_requests' => $this->modules->enabled(Module::ConnectionRequest)
                && $reader->can('viewConnectionRequests', $member),
            'view_works' => $works,
            'view_work_reports' => $works,
            'view_requests' => $approval && $reader->can('viewRequests', $member),
            // The old version hides this for an administrator other than
            // the reader themselves (`members.php:2322`); the groups it
            // asks about become roles in F4.6, where the action lands.
            'change_password' => ! $former && $reader->can('editPassword', $member),
            'change_application_password' => ! $former && $reader->can('editApplicationPassword', $member),
            'view_favourite_pages' => $reader->id === $owner->id,
        ];
    }

    /**
     * Which of the page's listings exist for this reader.
     *
     * The tab bar is drawn before any of them is asked for, so the detail
     * says which ones are there; otherwise the page would have to call all
     * five and see which refuse.
     *
     * @return array<string, bool>
     */
    public function sectionsFor(User $reader): array
    {
        return [
            'users' => true,
            'contacts' => true,
            'tickets' => $this->modules->enabled(Module::TicketSystem)
                && $reader->can('ticket_system.ticket.view'),
            'membership_interrupts' => $this->settings->bool('membership_interrupt_enabled'),
            'ip_addresses' => $this->settings->bool('redirection_enabled'),
        ];
    }
}
