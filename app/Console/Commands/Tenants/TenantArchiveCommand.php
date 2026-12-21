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
    Archivovaný tenant zmizí z přepínače i z pohledu „Vše“ a jeho adresa
    otevře „Vše“. Jeho členové se nepřihlásí.
    TEXT;

    public function handle(): int
    {
        $tenant = $this->tenant();

        if (! $tenant instanceof Tenant) {
            return self::FAILURE;
        }

        if ($this->option('restore') === true) {
            $tenant->restore();
            $this->info("Tenant {$tenant->name} je zase aktivní.");

            return self::SUCCESS;
        }

        $tenant->delete();
        $this->info("Tenant {$tenant->name} je archivovaný.");

        return self::SUCCESS;
    }
}
