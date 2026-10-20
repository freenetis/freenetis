<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Katalog oprávnění — co všechno se v aplikaci dá povolit.
 *
 * Seznam je generovaný ze staré verze (`docs/permissions/`): sjednocení
 * toho, co `axo_doc.xml` kontroluje v kódu, a toho, co je v produkci
 * skutečně uděleno. Role a jejich přiřazení katalog nenese — ty přináší
 * převod staré instalace (F2b.4) nebo je zakládá správce.
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = Config::string('auth.defaults.guard', 'web');
        $now = now();

        $rows = array_map(static fn (string $name): array => [
            'name' => $name,
            'guard_name' => $guard,
            'created_at' => $now,
            'updated_at' => $now,
        ], $this->catalogue());

        Permission::query()->upsert($rows, ['name', 'guard_name'], ['updated_at']);
    }

    /** @return list<string> */
    public function catalogue(): array
    {
        /** @var list<string> $catalogue */
        $catalogue = require __DIR__.'/data/permissions.php';

        return $catalogue;
    }
}
