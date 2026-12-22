<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Tenants\TenantColor;
use App\Models\Tenant;
use App\Models\TenantType;
use App\Support\Modules\Module;
use Illuminate\Database\Seeder;

/** The two tenants of the development machine: the association, and a firm that runs only its own network. */
class TenantSeeder extends Seeder
{
    public const string SLUG = 'sdruzeni';

    public const string FIRM = 'vnitrni-sit';

    /** What a firm's network does without: money and the life of members. */
    private const array NOT_OF_A_FIRM = [
        Module::Approval,
        Module::ConnectionRequest,
        Module::Finance,
        Module::MembershipInterrupt,
        Module::Redirection,
    ];

    public function run(): void
    {
        $provider = TenantType::query()->firstOrCreate(['name' => 'Poskytovatel připojení'], ['modules' => array_map(
            static fn (Module $module): string => $module->value,
            Module::ofTenants(),
        )]);
        $firm = TenantType::query()->firstOrCreate(['name' => 'Vnitřní síť'], ['modules' => array_values(array_map(
            static fn (Module $module): string => $module->value,
            array_filter(Module::ofTenants(), static fn (Module $module): bool => ! in_array($module, self::NOT_OF_A_FIRM, true)),
        ))]);

        Tenant::query()->firstOrCreate(['slug' => self::SLUG], ['name' => 'Sdružení', 'color' => TenantColor::Indigo, 'short' => 'SD', 'tenant_type_id' => $provider->id]);
        Tenant::query()->firstOrCreate(['slug' => self::FIRM], ['name' => 'Vnitřní síť', 'color' => TenantColor::Teal, 'short' => 'VS', 'tenant_type_id' => $firm->id]);
    }
}
