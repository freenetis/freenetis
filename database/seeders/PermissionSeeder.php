<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * The permission catalogue.
 *
 * The list comes from the legacy app (`docs/permissions/`): the union of what
 * `axo_doc.xml` checks in code and what is granted in production; beside it
 * the rights the new version decided on and those of the installation. Roles and
 * their assignments come from the legacy conversion or from an administrator.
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

    /**
     * The legacy catalogue plus the permissions the new version decided on,
     * which cannot be derived from the generated list.
     *
     * @return list<string>
     */
    public function catalogue(): array
    {
        /** @var list<string> $legacy */
        $legacy = require __DIR__.'/data/permissions.php';
        /** @var list<string> $decided */
        $decided = require __DIR__.'/data/permissions-decided.php';

        $catalogue = array_values(array_unique([...$legacy, ...$decided, ...$this->installation()]));
        sort($catalogue);

        return $catalogue;
    }

    /**
     * The rights of the installation, given in team 0.
     *
     * @return list<string>
     */
    public function installation(): array
    {
        /** @var list<string> $installation */
        $installation = require __DIR__.'/data/permissions-installation.php';

        return $installation;
    }
}
