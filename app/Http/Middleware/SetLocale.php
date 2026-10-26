<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Locale\Locales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Jazyk požadavku z `Accept-Language`, ne ze segmentu URL (4.2).
 *
 * `Vary: Accept-Language` u odpovědi je nutnost, ne zdvořilost: bez něj by
 * cache mezi frontendem a backendem vrátila českou odpověď anglickému
 * čtenáři.
 */
class SetLocale
{
    public function __construct(private readonly Locales $locales) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $explicit = $request->query('lang');

        $locale = $this->locales->negotiate(
            is_string($explicit) ? $explicit : null,
            $request->getLanguages(),
        );

        App::setLocale($locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);
        $response->setVary('Accept-Language', replace: false);

        return $response;
    }
}
