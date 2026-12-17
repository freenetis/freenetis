<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Settings\SettingCatalogue;
use Illuminate\Database\Seeder;

/**
 * Seeds no values: what is not in the table takes the catalogue default.
 * Loading the catalogue here makes a typo in the generated file fail at
 * install time instead of at runtime.
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = app(SettingCatalogue::class);

        $this->command?->info(sprintf(
            'Katalog nastavení: %d klíčů.',
            count($catalogue->all()),
        ));
    }
}
