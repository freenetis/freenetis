<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data, se kterými se dá aplikace proklikat.
 *
 * Členěno po doménách, ne po modelech: řádek, který nikam nepatří, se na
 * žádné stránce neukáže, takže každý seeder skládá souvislý graf — člen
 * má uživatele, ti kontakty, zařízení rozhraní a adresy. Že při tom
 * nezůstala prázdná tabulka, hlídá `SeededDataTest`.
 *
 * Málo, ale úplné: desítky členů a k nim všechno ostatní, aby naplnění
 * databáze trvalo sekundy.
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
        ]);
    }
}
