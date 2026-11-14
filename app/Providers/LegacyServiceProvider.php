<?php

declare(strict_types=1);

namespace App\Providers;

use App\Legacy\Preflight\Checks\AddressCheck;
use App\Legacy\Preflight\Checks\BalanceCheck;
use App\Legacy\Preflight\Checks\DaylightSavingCheck;
use App\Legacy\Preflight\Checks\DuplicateCheck;
use App\Legacy\Preflight\Checks\EncodingCheck;
use App\Legacy\Preflight\Checks\FilesCheck;
use App\Legacy\Preflight\Checks\FileSyncCheck;
use App\Legacy\Preflight\Checks\GpsCheck;
use App\Legacy\Preflight\Checks\JsonCheck;
use App\Legacy\Preflight\Checks\LeftBehindTablesCheck;
use App\Legacy\Preflight\Checks\LengthCheck;
use App\Legacy\Preflight\Checks\NulByteCheck;
use App\Legacy\Preflight\Checks\NumberCheck;
use App\Legacy\Preflight\Checks\OrphanCheck;
use App\Legacy\Preflight\Checks\RequiredNullCheck;
use App\Legacy\Preflight\Checks\SchemaVersionCheck;
use App\Legacy\Preflight\Checks\SettingsCheck;
use App\Legacy\Preflight\Checks\TargetSchemaCheck;
use App\Legacy\Preflight\Checks\ZeroDateCheck;
use App\Legacy\Preflight\Preflight;
use Illuminate\Support\ServiceProvider;

/**
 * Převod staré instalace (fáze 2b). Celé `app/Legacy/` po okně přepnutí
 * odchází (5.8) — i s tímhle providerem.
 */
class LegacyServiceProvider extends ServiceProvider
{
    /** Pořadí je pořadí v reportu: nejdřív to, co rozhoduje o všem. */
    private const array CHECKS = [
        SchemaVersionCheck::class,
        TargetSchemaCheck::class,
        LeftBehindTablesCheck::class,
        ZeroDateCheck::class,
        RequiredNullCheck::class,
        OrphanCheck::class,
        DuplicateCheck::class,
        NulByteCheck::class,
        NumberCheck::class,
        LengthCheck::class,
        AddressCheck::class,
        JsonCheck::class,
        DaylightSavingCheck::class,
        EncodingCheck::class,
        BalanceCheck::class,
        GpsCheck::class,
        FilesCheck::class,
        FileSyncCheck::class,
        SettingsCheck::class,
    ];

    public function register(): void
    {
        $this->app->bind(Preflight::class, fn (): Preflight => new Preflight(
            array_map(fn (string $check): object => $this->app->make($check), self::CHECKS),
        ));
    }
}
