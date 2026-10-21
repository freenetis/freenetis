<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Backup\DatabaseDump;
use App\Domain\Backup\DatabaseTarget;
use App\Domain\Backup\SchemaVersion;
use App\Support\StringKeys;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Process\Factory as Process;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

/**
 * Záloha a obnova (5.15) — poskládání závislostí.
 *
 * Doména o konfiguraci Laravelu neví; přístup k databázi dostane jako
 * hodnotový objekt, aby šla spustit i proti jinému spojení.
 */
class BackupServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DatabaseTarget::class, static function (): DatabaseTarget {
            $default = Config::string('database.default');

            return DatabaseTarget::fromConfig(
                StringKeys::of(Config::array('database.connections.'.$default)),
            );
        });

        $this->app->bind(SchemaVersion::class, static fn (Application $app): SchemaVersion => new SchemaVersion(
            $app->make(DatabaseManager::class)->connection(),
        ));

        $this->app->bind(DatabaseDump::class, static fn (Application $app): DatabaseDump => new DatabaseDump(
            $app->make(Process::class),
            $app->make(DatabaseTarget::class),
        ));
    }
}
