<?php

declare(strict_types=1);

use App\Domain\Backup\BackupConfiguration;
use App\Domain\Backup\BackupSchedule;
use Illuminate\Support\Facades\Schedule;

// Every frequency is registered on its own and `when()` asks the settings only when the task is due, so the database
// is read neither on every artisan run nor during installation, when `settings` does not exist yet.

foreach (BackupSchedule::cases() as $schedule) {
    $schedule->applyTo(Schedule::command('freenetis:backup'))
        ->when(static function () use ($schedule): bool {
            $configuration = app(BackupConfiguration::class);

            return $configuration->enabled() && $configuration->schedule() === $schedule->value;
        })
        ->onOneServer()
        ->withoutOverlapping();
}

Schedule::command('freenetis:activity:prune')->daily()->onOneServer()->withoutOverlapping();

// After midnight, so a membership ends the day after its last one; a night that was missed is caught up by the next.
Schedule::command('freenetis:memberships:end')->dailyAt('00:05')->onOneServer()->withoutOverlapping();
