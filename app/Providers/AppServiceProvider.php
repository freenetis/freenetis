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
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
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

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        PostgresTypes::register();
        AuthorizationWaiver::register();
        MemberCallbacks::register($this->app->make(BackendCallbacks::class));

        // Session a CSRF token si drží server frontendu ve vlastních cookies
        // `httpOnly` a posílá je zpátky (15.3); prohlížeč backend nevidí.
        // Šifrovaná cookie má při každé odpovědi jiný tvar (nový IV), takže
        // by ji frontend musel přepisovat po každém požadavku — a zápis
        // cookie v Nextu obnoví stránku. Nešifrované zůstávají stejné, dokud
        // se session neobnoví; token pak jde jako `X-CSRF-TOKEN`.
        EncryptCookies::except([Config::string('session.cookie'), 'XSRF-TOKEN']);

        Hash::extend('freenetis', fn (): LegacyAwareHasher => new LegacyAwareHasher(
            new BcryptHasher([
                'rounds' => Config::integer('hashing.bcrypt.rounds', 12),
                'verify' => true,
            ]),
        ));
    }
}
