<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use App\Models\UserFavouritePage;
use App\Models\Vlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Vývojová databáze, do které se dá přihlásit (P3) — jen pro lokální
 * vývoj, produkční dump do ní nepatří.
 *
 * Účet `vyvoj` / heslo `vyvoj-heslo` má roli se všemi oprávněními.
 * Úvodní stránkou mu jsou VLANy, první skutečné stránky nové verze.
 */
class DevelopmentSeeder extends Seeder
{
    public const string LOGIN = 'vyvoj';

    public const string PASSWORD = 'vyvoj-heslo';

    public function run(): void
    {
        $role = Role::findOrCreate('Vývoj');
        $role->syncPermissions(Permission::all());

        $user = User::query()->where('login', self::LOGIN)->first() ?? User::factory()->createOne([
            'member_id' => Member::factory(),
            'login' => self::LOGIN,
            'name' => 'Vývojový',
            'surname' => 'Účet',
            'pre_title' => null,
            'middle_name' => null,
            'post_title' => null,
            'password' => Hash::make(self::PASSWORD),
            'password_is_onetime' => false,
            'type' => UserKind::MainUser,
        ]);
        $user->assignRole($role);

        UserFavouritePage::query()->firstOrCreate(
            ['user_id' => $user->id, 'page' => 'vlans/show_all'],
            ['title' => 'VLANy', 'default_page' => true],
        );

        foreach ([[1, 'Správa'], [10, 'Klienti'], [20, 'Kamery']] as [$tag, $name]) {
            Vlan::query()->firstOrCreate(['tag_802_1q' => $tag], ['name' => $name]);
        }
    }
}
