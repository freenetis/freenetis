<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Settings\SettingCatalogue;
use Illuminate\Database\Seeder;

/**
 * Nastavení se **neseeduje hodnotami** — co není v tabulce, platí z výchozí
 * hodnoty v katalogu. Seeder jen ověří, že katalog jde načíst, aby se
 * překlep v generovaném souboru projevil při instalaci, ne až za běhu.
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
