<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenants;

use App\Domain\Tenants\Actions\GiveRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Models\Role;

final class TenantGrantCommand extends Command
{
    use FindsTenant;

    protected $signature = 'freenetis:tenant:grant
        {tenant : slug tenanta}
        {login : přihlašovací jméno uživatele}
        {role : jméno role}
        {--revoke : roli v tenantu odebrat}';

    protected $description = 'Dá uživateli roli v tenantu, nebo mu ji tam odebere.';

    protected $help = <<<'TEXT'
    Role jsou společné celé instalaci; tenant určuje, kde role platí.
    Uživatel, který v tenantu nemá žádnou roli, tenanta nevidí.
    TEXT;

    public function handle(GiveRole $give): int
    {
        $tenant = $this->tenant();
        $user = User::query()->where('login', $this->argument('login'))->first();
        $role = Role::query()->where('guard_name', Config::string('auth.defaults.guard', 'web'))->where('name', $this->argument('role'))->first();

        if (! $tenant instanceof Tenant) {
            return self::FAILURE;
        }

        if (! $user instanceof User || ! $role instanceof Role) {
            $this->error($user instanceof User ? 'Taková role neexistuje.' : 'Takový uživatel neexistuje.');

            return self::FAILURE;
        }

        $give->handle($user, $role, $tenant->id, $this->option('revoke') === true);

        if ($tenant->trashed()) {
            $this->warn("Tenant {$tenant->name} je archivovaný: role začne platit, až ho obnovíte.");
        }

        $login = is_string($user->login) ? $user->login : (string) $user->id;
        $this->info($this->option('revoke') === true
            ? "{$login} už v tenantu {$tenant->name} nemá roli {$role->name}."
            : "{$login} má v tenantu {$tenant->name} roli {$role->name}.");

        return self::SUCCESS;
    }
}
