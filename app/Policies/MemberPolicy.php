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
