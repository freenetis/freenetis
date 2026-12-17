<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The catalogues the application cannot run without, plus workable data on
 * a development machine.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local')) {
            $this->call(TestDataSeeder::class);

            return;
        }

        $this->call([PermissionSeeder::class, SettingSeeder::class]);
    }
}
