<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Users\Queries\UserTenants;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Log\Context\Repository;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Role;

final class TenancyServiceProvider extends ServiceProvider
{
    private const string QUEUED_TENANTS = 'freenetis.tenants';

    /** @var array<class-string, bool> */
    private static array $tenanted = [];

    public function register(): void
    {
        $this->app->scoped(Tenancy::class);
        $this->app->scoped(TenantPermissions::class);
        $this->app->scoped(UserTenants::class);
    }

    public function boot(): void
    {
        $this->travelWithJobs();

        Event::listen(static function (ConnectionEstablished $event): void {
            if ($event->connectionName === Config::string('database.default')) {
                app(Tenancy::class)->reapply();
            }
        });

        // A role is defined once for the installation and given in a tenant, never kept in the team it was made in.
        Role::saving(static function (Role $role): void {
            $role->setAttribute('tenant_id', null);
        });

        Event::listen(
            [RoleAttachedEvent::class, RoleDetachedEvent::class, PermissionAttachedEvent::class, PermissionDetachedEvent::class],
            static fn () => app(TenantPermissions::class)->forget(),
        );

        // A policy deciding about a record of a tenant asks its permissions, settings and modules in that tenant.
        Gate::before($this->decideInTheTenantOfTheRecord(...));
    }

    /**
     * @param  array<mixed>  $arguments
     */
    private function decideInTheTenantOfTheRecord(User $user, string $ability, array $arguments): bool|Response|null
    {
        $tenancy = app(Tenancy::class);
        $record = $arguments[0] ?? null;

        if ($record instanceof Model && $this->tenanted($record)) {
            $tenant = $record->getAttribute('tenant_id');
            // A stored record read without its tenant is asked about where the request writes, else refused.
            $tenant = is_int($tenant) || ! $record->exists ? $tenant : ($tenancy->writing() ?? false);
            if ($tenant === false) {
                return false;
            }

            if (is_int($tenant) && $tenancy->subject() !== $tenant) {
                return $tenancy->about($tenant, static fn (): Response => Gate::forUser($user)->inspect($ability, $arguments));
            }
        }

        return app(TenantPermissions::class)->allows($user, $ability) ? true : null;
    }

    private function tenanted(Model $record): bool
    {
        return self::$tenanted[$record::class] ??= in_array(BelongsToTenant::class, class_uses_recursive($record), true);
    }

    /** A queued job, a notification or a mail runs in the tenants it was dispatched in, or in none. */
    private function travelWithJobs(): void
    {
        Context::dehydrating(static function (Repository $context): void {
            $context->addHidden(self::QUEUED_TENANTS, app(Tenancy::class)->visible());
        });

        Context::hydrated(static function (Repository $context): void {
            $tenants = $context->getHidden(self::QUEUED_TENANTS);
            app(Tenancy::class)->resume(is_array($tenants) ? array_values(array_filter($tenants, is_int(...))) : null);
        });
    }
}
