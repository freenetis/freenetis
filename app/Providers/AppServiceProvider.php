<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Activity\Actions\ForgetPerson;
use App\Domain\Activity\ActivityRequest;
use App\Domain\Dashboard\WidgetRegistry;
use App\Http\History\ReadableHistories;
use App\Http\History\UserHistory;
use App\Models\Member;
use App\Models\User;
use App\Support\Database\MorphMap;
use App\Support\Database\PostgresTypes;
use App\Support\Hashing\LegacyAwareHasher;
use App\Support\Locale\Locales;
use App\Support\Modules\Modules;
use App\Support\Routing\AuthorizationWaiver;
use App\Support\Settings\SettingCatalogue;
use App\Support\Settings\Settings;
use App\Support\Version\ProductVersion;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    /** The route parameters that name a record by its numeric id. */
    private const array RECORD_KEYS = ['affiliation', 'contact', 'member', 'operator', 'sshKey', 'tableView', 'user', 'vlan'];

    public function register(): void
    {
        // A command of the installation works as the owner of the schema; a worker of the queue serves the tenants.
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            Config::set('database.default', 'maintenance');
        }
        $this->app->singleton(SettingCatalogue::class);
        $this->app->scoped(Settings::class);
        $this->app->scoped(Modules::class);
        $this->app->scoped(ActivityRequest::class);
        $this->app->scoped(ReadableHistories::class);
        $this->app->scoped(UserHistory::class);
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
        Relation::enforceMorphMap(MorphMap::MODELS);
        Event::listen(static function (CommandStarting $event): void {
            if (in_array($event->command, ['queue:work', 'queue:listen'], true)) {
                Config::set('database.default', 'pgsql');
            }
        });
        User::forceDeleting(static fn (User $user) => app(ForgetPerson::class)->handle($user));
        Member::forceDeleting(static fn (Member $member) => app(ForgetPerson::class)->handle($member));
        User::forceDeleted(static fn (User $user) => app(ForgetPerson::class)->silenceDeletion($user));
        Member::forceDeleted(static fn (Member $member) => app(ForgetPerson::class)->silenceDeletion($member));

        // A number longer than a bigint would reach the database and fail there instead of answering 404.
        Route::patterns(array_fill_keys(self::RECORD_KEYS, '[0-9]{1,18}'));
        Route::pattern('tenant', '[a-z0-9][a-z0-9-]{0,49}');
        AuthorizationWaiver::register();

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
