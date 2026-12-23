<?php

declare(strict_types=1);

use App\Exceptions\RefusalRenderer;
use App\Http\Middleware\NarrowTenants;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SetLocale;
use App\Support\Tenancy\TenantMissing;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::group([], __DIR__.'/../routes/discovery.php');

            Route::middleware(['web', ResolveTenant::class, NarrowTenants::class])
                ->prefix('app/v1/t/{tenant}')
                ->name('app.t.')
                ->group(__DIR__.'/../routes/app.php');

            Route::middleware(['web', ResolveTenant::class, NarrowTenants::class])
                ->prefix('app/v1')
                ->name('app.')
                ->group(__DIR__.'/../routes/app.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SetLocale::class);
        $middleware->trimStrings(except: ['old_password', 'application_password', 'application_password_confirmation']);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ResolveTenant::class);
        $middleware->appendToPriorityList(after: SubstituteBindings::class, append: NarrowTenants::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The frontend behind `/app/*` reads JSON even from an error, a 419 and a 422 included.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*')
                || $request->is('app/*')
                || $request->expectsJson(),
        );

        $exceptions->render(static fn (UniqueConstraintViolationException $clash, Request $request): ?JsonResponse => $request->is('app/*')
            ? new JsonResponse(['message' => __('errors.409')], 409)
            : null);

        // A new record in the view "Vše" waits for the choice of its tenant.
        $exceptions->render(static fn (TenantMissing $missing, Request $request): ?JsonResponse => $request->is('app/*')
            ? new JsonResponse(['message' => __('errors.tenant')], 409)
            : null);

        $exceptions->render(new RefusalRenderer);
    })->create();
