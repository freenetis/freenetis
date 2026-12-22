<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenants;

use App\Domain\Tenants\Queries\RowRulesHold;
use App\Models\Tenant;
use Illuminate\Console\Command;

final class TenantListCommand extends Command
{
    protected $signature = 'freenetis:tenant:list';

    protected $description = 'Vypíše tenanty instalace s jejich typem, archivované také.';

    public function handle(RowRulesHold $rules): int
    {
        $this->table(
            ['slug', 'název', 'zkratka', 'barva', 'typ', 'archivován'],
            Tenant::withTrashed()->with('type')->orderBy('id')->get()->map(static fn (Tenant $tenant): array => [
                $tenant->slug,
                $tenant->name,
                $tenant->short,
                $tenant->color->value,
                $tenant->type?->name,
                $tenant->deleted_at?->toDateTimeString() ?? '',
            ])->all(),
        );

        if (! $rules->check()) {
            $this->warn(RowRulesHold::WARNING);
        }

        return self::SUCCESS;
    }
}
