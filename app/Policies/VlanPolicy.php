<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * `Vlans_Controller` × `vlan` staré verze. VLAN nemá vlastníka, takže
 * varianty `.own` z katalogu tu nic neznamenají.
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
