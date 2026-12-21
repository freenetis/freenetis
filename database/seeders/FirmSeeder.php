<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Tenants\Actions\GiveRole;
use App\Models\AddressPoint;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vlan;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * The firm's network, run in its tenant: its VLANs, the development account with its role here too, and a guest -
 * an employee of the firm, whose home tenant this is, with a role in the association only.
 */
class FirmSeeder extends Seeder
{
    public const string GUEST = 'host';

    public const string GUEST_PASSWORD = 'host-heslo';

    /** @var list<string> */
    private const array ENABLED = ['networks_enabled', 'notification_enabled', 'ticket_system_enabled', 'works_enabled'];

    /** @var list<string> */
    private const array GUEST_SEES = ['vlans.vlan.view', 'members.view', 'members.name.view'];

    public function run(GiveRole $give, Settings $settings, Tenancy $tenancy): void
    {
        foreach (self::ENABLED as $name) {
            $settings->set($name, true);
        }

        foreach ([[100, 'Kancelář'], [101, 'Hosté'], [102, 'Tiskárny']] as [$tag, $name]) {
            Vlan::query()->firstOrCreate(['tag_802_1q' => $tag], ['name' => $name]);
        }

        $here = $tenancy->writing() ?? 0;
        $developer = User::query()->where('login', DevelopmentSeeder::LOGIN)->firstOrFail();
        $give->handle($developer, Role::findOrCreate('Vývoj'), $here);

        $guest = User::query()->where('login', self::GUEST)->first() ?? User::factory()->createOne([
            'member_id' => Member::factory()->state(array_filter([
                'name' => 'Jana Hostová',
                'type' => 2,
                'address_point_id' => AddressPoint::query()->value('id'),
            ])),
            'login' => self::GUEST,
            'name' => 'Jana',
            'surname' => 'Hostová',
            'pre_title' => null,
            'middle_name' => null,
            'post_title' => null,
            'password' => Hash::make(self::GUEST_PASSWORD),
            'password_is_onetime' => false,
            'type' => UserKind::MainUser,
        ]);
        $role = Role::findOrCreate('Host');
        $role->syncPermissions(self::GUEST_SEES);
        $give->handle($guest, $role, Tenant::query()->where('slug', TenantSeeder::SLUG)->firstOrFail()->id);
    }
}
