<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

/**
 * Vzor pro všechny Policy v portu.
 *
 * spatie drží katalog a přiřazení, Policy rozhoduje nad konkrétním
 * záznamem (5.5). Dnešní `$axo_section` × `$axo_value` je jméno oprávnění
 * (`members.edit`), dnešní `own` varianta druhé oprávnění
 * (`members.edit.own`). Volající píše `$this->authorize('update', $member)`
 * a **vlastnictví nejde nepředat**, protože záznam je argument — na rozdíl
 * od staré verze, kde se `$member_id` předával zvlášť a dal se vynechat.
 */
class MemberPolicy
{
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

    public function update(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.edit', 'members.edit.own', $member);
    }

    /** Mazání `own` variantu nemá: stará verze se ptá bez záznamu (`MY_Controller:941`) a v katalogu `members.delete.own` není. */
    public function delete(User $user, Member $member): bool
    {
        return $user->can('members.delete');
    }

    /**
     * Actions of the member's page that carry a right of their own.
     *
     * Each is the pair the old version asks with the member's id, so the
     * `own` variant answers for a reader looking at their own member. Both
     * names are spelled out so the catalogue test can see them.
     */
    public function viewTransfers(User $user, Member $member): bool
    {
        return $this->allows($user, 'accounts.transfers.view', 'accounts.transfers.view.own', $member);
    }

    public function viewFees(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.fees.view', 'members.fees.view.own', $member);
    }

    public function viewAllowedSubnets(User $user, Member $member): bool
    {
        return $this->allows(
            $user,
            'allowed_subnets.allowed_subnet.view',
            'allowed_subnets.allowed_subnet.view.own',
            $member,
        );
    }

    public function viewRegistrationExport(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.registration_export.view', 'members.registration_export.view.own', $member);
    }

    public function viewConnectionRequests(User $user, Member $member): bool
    {
        return $this->allows($user, 'connection_requests.request.view', 'connection_requests.request.view.own', $member);
    }

    public function viewWorks(User $user, Member $member): bool
    {
        return $this->allows($user, 'works.work.view', 'works.work.view.own', $member);
    }

    public function viewRequests(User $user, Member $member): bool
    {
        return $this->allows($user, 'requests.request.view', 'requests.request.view.own', $member);
    }

    public function viewDevices(User $user, Member $member): bool
    {
        return $this->allows($user, 'devices.view', 'devices.view.own', $member);
    }

    public function viewUsers(User $user, Member $member): bool
    {
        return $this->allows($user, 'users.view', 'users.view.own', $member);
    }

    public function createUsers(User $user, Member $member): bool
    {
        return $this->allows($user, 'users.new', 'users.new.own', $member);
    }

    public function editUsers(User $user, Member $member): bool
    {
        return $this->allows($user, 'users.edit', 'users.edit.own', $member);
    }

    public function deleteUsers(User $user, Member $member): bool
    {
        return $this->allows($user, 'users.delete', 'users.delete.own', $member);
    }

    public function editWorks(User $user, Member $member): bool
    {
        return $this->allows($user, 'works.work.edit', 'works.work.edit.own', $member);
    }

    public function newMembershipInterrupt(User $user, Member $member): bool
    {
        return $this->allows(
            $user,
            'members.membership_interrupts.new',
            'members.membership_interrupts.new.own',
            $member,
        );
    }

    public function editMembershipInterrupt(User $user, Member $member): bool
    {
        return $this->allows(
            $user,
            'members.membership_interrupts.edit',
            'members.membership_interrupts.edit.own',
            $member,
        );
    }

    public function editPassword(User $user, Member $member): bool
    {
        return $this->allows($user, 'users.password.edit', 'users.password.edit.own', $member);
    }

    public function editApplicationPassword(User $user, Member $member): bool
    {
        return $this->allows($user, 'users.application_password.edit', 'users.application_password.edit.own', $member);
    }

    public function newMembershipTransfer(User $user, Member $member): bool
    {
        return $this->allows(
            $user,
            'membership_transfers.membership_transfer.new',
            'membership_transfers.membership_transfer.new.own',
            $member,
        );
    }

    public function editMembershipTransfer(User $user, Member $member): bool
    {
        return $this->allows(
            $user,
            'membership_transfers.membership_transfer.edit',
            'membership_transfers.membership_transfer.edit.own',
            $member,
        );
    }

    public function deleteMembershipTransfer(User $user, Member $member): bool
    {
        return $this->allows(
            $user,
            'membership_transfers.membership_transfer.delete',
            'membership_transfers.membership_transfer.delete.own',
            $member,
        );
    }

    /**
     * Fields the detail only sends to a reader who may see them.
     *
     * The old version asks a separate right per field and blanks the value
     * otherwise (`members.php:2380-2405`). As policy abilities they are
     * reachable from `$user->can(...)` and from a resource's `when()`,
     * which is where the decision belongs.
     */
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

    public function viewOrganizationIdentifier(User $user): bool
    {
        return $user->can('members.organization_id.view');
    }

    public function viewVatOrganizationIdentifier(User $user): bool
    {
        return $user->can('members.vat_organization_identifier.view');
    }

    public function manageVariableSymbols(User $user, Member $member): bool
    {
        return $this->allows($user, 'variable_symbols.view', 'variable_symbols.view.own', $member);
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

    /**
     * The application password and the comment of a user are asked with the
     * **member** whose page it is, not with the user who owns them — that is
     * how the old version keys them (`members.php:2390`), and the field
     * belongs to the page, not to the record.
     */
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

    /**
     * Právo na všechny záznamy, nebo právo na vlastní a je to vlastní.
     *
     * Obě jména jsou ve volání vypsaná, aby šlo strojem ověřit, že jsou
     * v katalogu: na jméno, které v katalogu není, odpoví spatie „nesmí“,
     * takže by překlep vypadal jako fungující autorizace.
     */
    private function allows(User $user, string $all, string $own, Member $member): bool
    {
        if ($user->can($all)) {
            return true;
        }

        return $user->can($own) && $member->id === $user->member_id;
    }
}
