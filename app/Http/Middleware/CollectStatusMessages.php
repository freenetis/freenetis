<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Ui\Envelope\StatusMessage;
use App\Ui\Envelope\StatusMessages;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Přenese hlášky, které přežily přesměrování, do sběrače na tenhle požadavek.
 *
 * Akce, která končí přesměrováním, nemá kam hlášku napsat — odpověď
 * vykreslí až požadavek, který přijde po ní. Stará verze to řešila relací
 * a tady zůstává u toho; rozdíl je, že z relace se čte na jednom místě.
 */
final class CollectStatusMessages
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var list<array{message?: mixed, type?: mixed}> $stored */
        $stored = $request->session()->pull(StatusMessages::SESSION_KEY, []);

        $messages = app(StatusMessages::class);

        foreach ($stored as $one) {
            $messages->add(StatusMessage::fromArray($one));
        }

        return $next($request);
    }
}
