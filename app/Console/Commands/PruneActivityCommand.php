<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Activity\Actions\PruneActivity;
use App\Support\Settings\Settings;
use Illuminate\Console\Command;

/** Runs daily from the scheduler; how long records stay is the setting `activity_log_keep_days`, 0 keeping them all. */
final class PruneActivityCommand extends Command
{
    protected $signature = 'freenetis:activity:prune';

    protected $description = 'Smaže z auditního záznamu, co je starší, než říká nastavení activity_log_keep_days.';

    public function handle(Settings $settings, PruneActivity $prune): int
    {
        $days = $settings->int('activity_log_keep_days');

        if ($days <= 0) {
            $this->info('Auditní záznam se drží celý (activity_log_keep_days = 0).');

            return self::SUCCESS;
        }

        $this->info("Smazáno záznamů starších {$days} dní: {$prune->execute($days)}.");

        return self::SUCCESS;
    }
}
