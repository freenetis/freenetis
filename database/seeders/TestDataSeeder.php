<?php

declare(strict_types=1);

namespace Database\Seeders;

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
            ModuleSeeder::class,
            CatalogueSeeder::class,
            MemberSeeder::class,
            DevelopmentSeeder::class,
            FinanceSeeder::class,
            NetworkSeeder::class,
            MessageSeeder::class,
            TicketSeeder::class,
            WorkSeeder::class,
            FileSeeder::class,
            KeySeeder::class,
            UserSurfaceSeeder::class,
            ActivitySeeder::class,
        ]);
    }
}
