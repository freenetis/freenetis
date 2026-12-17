<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use Illuminate\Console\Scheduling\Event;

/** An enum, not a cron expression in the settings: a typo in cron cannot silently switch the backup off. */
enum BackupSchedule: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    public function applyTo(Event $event): Event
    {
        return match ($this) {
            self::Daily => $event->dailyAt('02:30'),
            self::Weekly => $event->weeklyOn(0, '02:30'),
            self::Monthly => $event->monthlyOn(1, '02:30'),
        };
    }
}
