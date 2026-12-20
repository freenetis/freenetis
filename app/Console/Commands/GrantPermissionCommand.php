<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Database\Seeders\PermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** A permission outside the catalogue is refused: spatie's own commands would create a misspelled one silently. */
final class GrantPermissionCommand extends Command
{
    protected $signature = 'freenetis:permission:grant
        {role : jméno role}
        {permission : jméno oprávnění z katalogu}
        {--revoke : oprávnění roli odebrat}';

    protected $description = 'Udělí roli oprávnění z katalogu, nebo jí ho odebere.';

    protected $help = <<<'TEXT'
    Takhle se uděluje, co převod ze staré verze neudělí sám, třeba
    skutečné smazání (`vlans.vlan.delete_permanently`).
    TEXT;

    public function handle(): int
    {
        $guard = Config::string('auth.defaults.guard', 'web');
        $role = Role::query()->where('guard_name', $guard)->where('name', $this->argument('role'))->first();
        $name = $this->argument('permission');
        $name = is_string($name) ? $name : '';

        if ($role === null) {
            $this->error('Taková role neexistuje.');

            return self::FAILURE;
        }

        if (! in_array($name, (new PermissionSeeder)->catalogue(), true)) {
            $this->error('Takové oprávnění v katalogu není.');

            return self::FAILURE;
        }

        $permission = Permission::findOrCreate($name, $guard);

        if ($this->option('revoke') === true) {
            $role->revokePermissionTo($permission);
            $this->info("Role {$role->name} už nemá {$permission->name}.");

            return self::SUCCESS;
        }

        $role->givePermissionTo($permission);
        $this->info("Role {$role->name} má {$permission->name}.");

        $archive = preg_replace('/\.(restore|delete_permanently)$/', '.view_archived', $name);

        if ($archive !== $name && is_string($archive) && ! $role->hasPermissionTo($archive, $guard)) {
            $this->warn("Bez {$archive} roli tohle oprávnění nic nedá: archiv neuvidí.");
        }

        return self::SUCCESS;
    }
}
