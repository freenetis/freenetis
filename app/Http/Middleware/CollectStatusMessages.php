<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Ui\Envelope\StatusMessage;
use App\Ui\Envelope\StatusMessages;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An action that ends in a redirect has no response to put its message in,
 * so the message waits in the session for the next request, as in legacy.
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
