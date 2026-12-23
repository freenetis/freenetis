<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Members\Actions\EndMemberships;
use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** Runs nightly from the scheduler, in every tenant in use. */
final class EndMembershipsCommand extends Command
{
    protected $signature = 'freenetis:memberships:end';

    protected $description = 'Ukončí členství, kterým včera nebo dřív prošel poslední den, a bývalým členům odebere zařízení podle nastavení.';

    public function handle(Tenancy $tenancy, EndMemberships $end): int
    {
        $failed = 0;

        foreach (Tenant::query()->orderBy('id')->get() as $tenant) {
            $done = $tenancy->within($tenant, static fn (): array => $end->handle(CarbonImmutable::today()));
            $failed += $done['failed'];
            $this->info("{$tenant->name}: ukončeno {$done['ended']}, bez zařízení nově {$done['stripped']}, selhalo {$done['failed']}.");
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
