<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Tenants\Actions\GiveRole;
use App\Models\Enums\UserKind;
use App\Models\User;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/** The administrator of the installation: its rights in team 0, no member and no role in any tenant. */
class InstallationSeeder extends Seeder
{
    public const string LOGIN = 'spravce';

    public const string PASSWORD = 'spravce-heslo';

    public function run(GiveRole $give, PermissionSeeder $permissions): void
    {
        $role = Role::findOrCreate('Správce instalace');
        $role->syncPermissions($permissions->installation());

        $admin = User::query()->where('login', self::LOGIN)->first() ?? User::factory()->createOne([
            'member_id' => null,
            'login' => self::LOGIN,
            'name' => 'Správce',
            'surname' => 'Instalace',
            'pre_title' => null,
            'middle_name' => null,
            'post_title' => null,
            'password' => Hash::make(self::PASSWORD),
            'password_is_onetime' => false,
            'type' => UserKind::MainUser,
        ]);
        $give->handle($admin, $role, TenantPermissions::INSTALLATION);
    }
}
