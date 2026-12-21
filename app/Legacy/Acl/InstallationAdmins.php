<?php

declare(strict_types=1);

namespace App\Legacy\Acl;

use App\Models\User;
use App\Support\Tenancy\TenantPermissions;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Whoever may edit the legacy groups gets the rights of the installation,
 * through a role of their own in team 0: a role is defined for every tenant
 * at once, so editing one is a right of the installation now.
 */
final readonly class InstallationAdmins
{
    public const string ROLE = 'Správci instalace';

    /** The legacy right that brings the rights of the installation. */
    public const string EDITS_GROUPS = 'aro_groups.aro_group.edit';

    private const int BATCH = 1000;

    public function __construct(private PermissionSeeder $catalogue) {}

    /**
     * @param  array<int, array<string, true>>  $wanted
     * @param  array<int, int>  $roles
     * @param  array<int, list<int>>  $users
     * @param  array<string, int>  $permissions
     * @return int how many users got the rights of the installation
     */
    public function grant(array $wanted, array $roles, array $users, array $permissions): int
    {
        $admins = [];

        foreach ($wanted as $group => $granted) {
            if (isset($granted[self::EDITS_GROUPS], $roles[$group])) {
                $admins += array_fill_keys($users[$roles[$group]] ?? [], true);
            }
        }

        if ($admins === []) {
            return 0;
        }

        $now = now();
        $role = DB::table('roles')->insertGetId([
            'name' => self::ROLE,
            'guard_name' => Config::string('auth.defaults.guard', 'web'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('role_has_permissions')->insert(array_map(
            static fn (string $name): array => ['role_id' => $role, 'permission_id' => $permissions[$name]],
            $this->catalogue->installation(),
        ));

        $type = (new User)->getMorphClass();

        foreach (array_chunk(array_keys($admins), self::BATCH) as $chunk) {
            DB::table('model_has_roles')->insert(array_map(static fn (int $user): array => [
                'tenant_id' => TenantPermissions::INSTALLATION,
                'role_id' => $role,
                'model_type' => $type,
                'model_id' => $user,
            ], $chunk));
        }

        return count($admins);
    }
}
