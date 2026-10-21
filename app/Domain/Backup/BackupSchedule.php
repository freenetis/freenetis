<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use Illuminate\Console\Scheduling\Event;

/**
 * Jak často plánovaná záloha běží.
 *
 * Výčet, ne cron výraz v nastavení: správce vybírá ze seznamu a překlep
 * v cronu nemůže zálohu tiše vypnout.
 */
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
