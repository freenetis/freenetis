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
