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
        return $this->allows($user, 'members.view', $member);
    }

    public function create(User $user): bool
    {
        return $user->can('members.new');
    }

    public function update(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.edit', $member);
    }

    public function delete(User $user, Member $member): bool
    {
        return $this->allows($user, 'members.delete', $member);
    }

    /** Právo na všechny záznamy, nebo právo na vlastní a je to vlastní. */
    private function allows(User $user, string $permission, Member $member): bool
    {
        if ($user->can($permission)) {
            return true;
        }

        return $user->can($permission.'.own') && $member->id === $user->member_id;
    }
}
