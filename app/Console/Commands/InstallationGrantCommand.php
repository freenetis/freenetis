<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Tenants\Actions\GiveRole;
use App\Models\User;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Models\Role;

final class InstallationGrantCommand extends Command
{
    protected $signature = 'freenetis:installation:grant
        {login : přihlašovací jméno uživatele}
        {role : jméno role}
        {--revoke : roli instalace odebrat}';

    protected $description = 'Dá uživateli roli v instalaci (tým 0), nebo mu ji odebere.';

    protected $help = <<<'TEXT'
    Práva instalace (tenanti, jejich typy, role, nastavení instalace) platí
    jen z role přidělené v instalaci, v žádném tenantu.
    TEXT;

    public function handle(GiveRole $give): int
    {
        $user = User::query()->where('login', $this->argument('login'))->first();
        $role = Role::query()->where('guard_name', Config::string('auth.defaults.guard', 'web'))->where('name', $this->argument('role'))->first();

        if (! $user instanceof User || ! $role instanceof Role) {
            $this->error($user instanceof User ? 'Taková role neexistuje.' : 'Takový uživatel neexistuje.');

            return self::FAILURE;
        }

        $give->handle($user, $role, TenantPermissions::INSTALLATION, $this->option('revoke') === true);
        $login = is_string($user->login) ? $user->login : (string) $user->id;
        $this->info($this->option('revoke') === true
            ? "{$login} už v instalaci nemá roli {$role->name}."
            : "{$login} má v instalaci roli {$role->name}.");

        return self::SUCCESS;
    }
}
