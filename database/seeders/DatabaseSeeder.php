<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Katalogy, bez kterých aplikace neběží (oprávnění, nastavení), a na
 * vývojovém stroji navíc data, se kterými se dá pracovat.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([PermissionSeeder::class, SettingSeeder::class]);

        if (app()->environment('local')) {
            $this->call(DevelopmentSeeder::class);
        }
    }
}
