<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** The framework's own text is never passed on, because its 404 names the model class. */
final class RefusalRenderer
{
    private const array TRANSLATED = [403, 404, 409, 428];

    public function __invoke(HttpExceptionInterface $exception, Request $request): ?JsonResponse
    {
        $status = $exception->getStatusCode();

        if (! $request->is('app/*') || ! in_array($status, self::TRANSLATED, true)) {
            return null;
        }

        return new JsonResponse(
            ['message' => $this->ownReason($exception) ?? __('errors.'.$status)],
            $status,
        );
    }

    private function ownReason(HttpExceptionInterface $exception): ?string
    {
        if ($exception instanceof Conflict) {
            return $exception->getMessage();
        }

        $previous = $exception->getPrevious();

        if (! $previous instanceof AuthorizationException) {
            return null;
        }

        // A refusal without a reason carries the framework's English default.
        $reason = $previous->getMessage();

        return $reason !== '' && $reason !== (new AuthorizationException)->getMessage() ? $reason : null;
    }
}
