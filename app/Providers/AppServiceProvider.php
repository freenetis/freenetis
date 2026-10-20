<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Database\PostgresTypes;
use App\Support\Hashing\LegacyAwareHasher;
use App\Support\Routing\AuthorizationWaiver;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        PostgresTypes::register();
        AuthorizationWaiver::register();

        Hash::extend('freenetis', fn (): LegacyAwareHasher => new LegacyAwareHasher(
            new BcryptHasher([
                'rounds' => Config::integer('hashing.bcrypt.rounds', 12),
                'verify' => true,
            ]),
        ));
    }
}
