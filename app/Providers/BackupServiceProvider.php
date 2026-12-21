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
 * The domain does not read Laravel's config: it gets the database access as a value object, so it can run against
 * another connection. A backup is taken by the owner of the schema, whom the row rules of the tenants do not hold.
 */
final class BackupServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DatabaseTarget::class, static fn (): DatabaseTarget => DatabaseTarget::fromConfig(
            StringKeys::of(Config::array('database.connections.maintenance')),
        ));

        $this->app->bind(SchemaVersion::class, static fn (Application $app): SchemaVersion => new SchemaVersion(
            $app->make(DatabaseManager::class)->connection('maintenance'),
        ));

        $this->app->bind(DatabaseDump::class, static fn (Application $app): DatabaseDump => new DatabaseDump(
            $app->make(Process::class),
            $app->make(DatabaseTarget::class),
        ));
    }
}
