<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AddressPoint;
use App\Models\Affiliation;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\Operator;
use App\Models\User;
use App\Models\UserFavouritePage;
use App\Models\Vlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * A development database one can log in to: the account `vyvoj` / `vyvoj-heslo` holds a role with every permission.
 */
class DevelopmentSeeder extends Seeder
{
    public const string LOGIN = 'vyvoj';

    public const string PASSWORD = 'vyvoj-heslo';

    public function run(): void
    {
        $role = Role::findOrCreate('Vývoj');
        $role->syncPermissions(Permission::all());

        // Id 1 is the association, so on a database with no member yet the sequence is moved past it.
        if (! Member::query()->exists()) {
            DB::statement("select setval(pg_get_serial_sequence('members', 'id'), ?)", [OperatorSeeder::ASSOCIATION]);
        }

        $user = User::query()->where('login', self::LOGIN)->first() ?? User::factory()->createOne([
            // An existing place where there is one, so that a seeded database gets no stray town and country.
            'member_id' => Member::factory()->state(array_filter([
                'name' => 'Vývojový Účet',
                'address_point_id' => AddressPoint::query()->value('id'),
            ])),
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
        $this->affiliate($user);

        UserFavouritePage::query()->firstOrCreate(
            ['user_id' => $user->id, 'page' => 'vlans/show_all'],
            ['title' => 'VLANy', 'default_page' => true],
        );

        foreach ([[1, 'Správa'], [10, 'Klienti'], [20, 'Kamery']] as [$tag, $name]) {
            Vlan::query()->firstOrCreate(['tag_802_1q' => $tag], ['name' => $name]);
        }
    }

    /** A member of the association like everyone, where there is one. */
    private function affiliate(User $user): void
    {
        $operator = Operator::query()->where('member_id', OperatorSeeder::ASSOCIATION)->value('id');

        if ($operator !== null && $user->member_id !== null) {
            Affiliation::query()->firstOrCreate(
                ['operator_id' => $operator, 'member_id' => $user->member_id],
                ['type' => 2, 'registration' => true, 'entrance_date' => now()->subMonths(10)->toDateString()],
            );
        }
    }
}
