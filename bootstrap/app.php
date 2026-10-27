<?php

declare(strict_types=1);

use App\Http\Middleware\CollectStatusMessages;
use App\Http\Middleware\EnsureModuleIsEnabled;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::group([], __DIR__.'/../routes/discovery.php');

            Route::middleware('web')
                ->prefix('app/v1')
                ->group(__DIR__.'/../routes/app.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['module' => EnsureModuleIsEnabled::class]);
        $middleware->append(SetLocale::class);
        $middleware->web(append: CollectStatusMessages::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // `/app/*` odpovídá frontendu, který čeká JSON i u chyby — včetně
        // 419 z CSRF a 422 z validace, kde by HTML stránka jen zmátla.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*')
                || $request->is('app/*')
                || $request->expectsJson(),
        );
    })->create();
