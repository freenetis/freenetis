<?php

declare(strict_types=1);

namespace App\Domain\Tenants\Actions;

use App\Models\User;
use App\Support\Tenancy\TenantPermissions;
use Spatie\Permission\Contracts\Role;
use Spatie\Permission\PermissionRegistrar;

/** Gives a user a role in one tenant, or in the installation (team 0), whatever tenant the caller is in. */
final readonly class GiveRole
{
    public function __construct(private PermissionRegistrar $registrar, private TenantPermissions $permissions) {}

    public function handle(User $user, Role $role, int $team, bool $take = false): void
    {
        $previous = $this->registrar->getPermissionsTeamId();
        $this->registrar->setPermissionsTeamId($team);

        try {
            $user->unsetRelation('roles');
            $take ? $user->removeRole($role) : $user->assignRole($role);
        } finally {
            $this->registrar->setPermissionsTeamId($previous);
            $user->unsetRelation('roles');
            $this->permissions->forget();
        }
    }
}
