<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Seeder;

/**
 * Data to click through the application with.
 *
 * Split by domain, not by model: a row that belongs nowhere shows on no
 * page, so each seeder builds a connected graph. `SeededDataTest` guards
 * that no table stays empty. Few rows, but complete, so seeding takes
 * seconds.
 */
class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            SettingSeeder::class,
            TenantSeeder::class,
        ]);

        $tenancy = app(Tenancy::class);
        $tenancy->within($this->tenant(TenantSeeder::SLUG), fn () => $this->call([
            ModuleSeeder::class,
            CatalogueSeeder::class,
            MemberSeeder::class,
            DevelopmentSeeder::class,
            FinanceSeeder::class,
            CustomerSeeder::class,
            NetworkSeeder::class,
            MessageSeeder::class,
            TicketSeeder::class,
            WorkSeeder::class,
            FileSeeder::class,
            KeySeeder::class,
            UserSurfaceSeeder::class,
            ActivitySeeder::class,
        ]));
        $tenancy->within($this->tenant(TenantSeeder::FIRM), fn () => $this->call(FirmSeeder::class));
        $tenancy->installation(fn () => $this->call(InstallationSeeder::class));
    }

    private function tenant(string $slug): Tenant
    {
        return Tenant::query()->where('slug', $slug)->firstOrFail();
    }
}
