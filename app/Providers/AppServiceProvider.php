<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Dashboard\WidgetRegistry;
use App\Domain\Members\MemberCallbacks;
use App\Support\Database\PostgresTypes;
use App\Support\Hashing\LegacyAwareHasher;
use App\Support\Locale\Locales;
use App\Support\Routing\AuthorizationWaiver;
use App\Support\Settings\SettingCatalogue;
use App\Support\Settings\Settings;
use App\Support\Version\ProductVersion;
use App\Ui\Envelope\StatusMessages;
use App\Ui\Grid\Rows\BackendCallbacks;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    /** The route parameters that name a record by its numeric id. */
    private const array RECORD_KEYS = ['member', 'vlan', 'tableView'];

    public function register(): void
    {
        $this->app->singleton(SettingCatalogue::class);
        $this->app->singleton(Settings::class);
        $this->app->scoped(StatusMessages::class);
        $this->app->singleton(BackendCallbacks::class);
        $this->app->singleton(WidgetRegistry::class, WidgetRegistry::standard(...));
        $this->app->bind(Locales::class, fn (): Locales => new Locales(
            array_values(array_filter(Config::array('freenetis.locales'), is_string(...))),
            Config::string('app.locale'),
        ));
        $this->app->singleton(ProductVersion::class, function (): ProductVersion {
            $build = Config::get('freenetis.build');

            return new ProductVersion(is_string($build) && $build !== '' ? $build : null);
        });
    }

    public function boot(): void
    {
        PostgresTypes::register();

        // A number longer than a bigint would reach the database and fail there instead of answering 404.
        Route::patterns(array_fill_keys(self::RECORD_KEYS, '[0-9]{1,18}'));
        AuthorizationWaiver::register();
        MemberCallbacks::register($this->app->make(BackendCallbacks::class));

        // The frontend's server keeps the session and CSRF cookies as its own `httpOnly` ones and sends them back; the
        // browser never sees the backend. An encrypted cookie changes with every response (new IV), and rewriting a
        // cookie in Next reloads the page; unencrypted ones stay until the session renews, the token going as `X-CSRF-TOKEN`.
        EncryptCookies::except([Config::string('session.cookie'), 'XSRF-TOKEN']);

        Hash::extend('freenetis', fn (): LegacyAwareHasher => new LegacyAwareHasher(
            new BcryptHasher([
                'rounds' => Config::integer('hashing.bcrypt.rounds', 12),
                'verify' => true,
            ]),
        ));
    }
}
