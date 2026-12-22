<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenants;

use App\Models\Tenant;
use Illuminate\Console\Command;

final class TenantArchiveCommand extends Command
{
    use FindsTenant;

    protected $signature = 'freenetis:tenant:archive
        {tenant : slug tenanta}
        {--restore : archivovaného tenanta obnovit}';

    protected $description = 'Archivuje tenanta, nebo ho obnoví. Data tenanta zůstávají.';

    protected $help = <<<'TEXT'
    Archivovaný tenant zmizí z přepínače i z pohledu na všechny organizace; jeho
    adresa pak otevře všechny organizace. Uživatel, který nemá roli v jiném tenantu, se přihlásí,
    ale nic neuvidí.
    TEXT;

    public function handle(): int
    {
        $tenant = $this->tenant();

        if (! $tenant instanceof Tenant) {
            return self::FAILURE;
        }

        if ($this->option('restore') === true) {
            if (! $tenant->trashed()) {
                $this->info("Tenant {$tenant->name} archivovaný není.");

                return self::SUCCESS;
            }

            $tenant->restore();
            $this->info("Tenant {$tenant->name} je zase aktivní.");

            return self::SUCCESS;
        }

        if ($tenant->trashed()) {
            $this->info("Tenant {$tenant->name} už archivovaný je.");

            return self::SUCCESS;
        }

        $tenant->delete();
        $this->info("Tenant {$tenant->name} je archivovaný.");

        return self::SUCCESS;
    }
}
