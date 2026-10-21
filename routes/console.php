<?php

declare(strict_types=1);

use App\Domain\Backup\BackupConfiguration;
use App\Domain\Backup\BackupSchedule;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Plánované úlohy
|--------------------------------------------------------------------------
|
| Záloha podle nastavení (5.15). Každá frekvence se registruje zvlášť
| a teprve `when()` se zeptá nastavení — ta podmínka se vyhodnocuje až
| ve chvíli, kdy úloha má běžet, takže se databáze nečte při každém
| spuštění artisanu ani při instalaci, kdy tabulka `settings` ještě není.
|
*/

foreach (BackupSchedule::cases() as $schedule) {
    $schedule->applyTo(Schedule::command('freenetis:backup'))
        ->when(static function () use ($schedule): bool {
            $configuration = app(BackupConfiguration::class);

            return $configuration->enabled() && $configuration->schedule() === $schedule->value;
        })
        ->onOneServer()
        ->withoutOverlapping();
}
