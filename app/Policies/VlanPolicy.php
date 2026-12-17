<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * What a reader may do with a VLAN, which has no owner, so the `.own` variants of the catalogue mean nothing here.
 */
class VlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('vlans.vlan.view');
    }

    public function create(User $user): bool
    {
        return $user->can('vlans.vlan.new');
    }

    public function update(User $user): bool
    {
        return $user->can('vlans.vlan.edit');
    }

    public function delete(User $user): bool
    {
        return $user->can('vlans.vlan.delete');
    }
}
