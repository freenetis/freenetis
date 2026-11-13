<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Ui\Envelope\UiView;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Omezení pokusů o přihlášení (P4). Stará verze žádné nemá, heslo jde
 * zkoušet bez konce.
 *
 * Počítají se **jen neúspěchy**: úspěšné přihlášení počítadlo účtu smaže,
 * takže kdo se jednou spletl, není potrestaný. Dvě počítadla, protože
 * každé chytá jiný útok — jméno a adresa zkoušení hesel na jeden účet,
 * samotná adresa zkoušení jednoho hesla na mnoho účtů. Limit adresy je
 * štědrý: za jednou veřejnou adresou může v komunitní síti stát víc členů.
 */
class ThrottleLoginAttempts
{
    public const int ATTEMPTS_PER_ACCOUNT = 5;

    public const int ATTEMPTS_PER_ADDRESS = 30;

    public const int LOCKOUT_SECONDS = 60;

    public function __construct(private readonly RateLimiter $limiter) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $limits = [
            $this->accountKey($request) => self::ATTEMPTS_PER_ACCOUNT,
            $this->addressKey($request) => self::ATTEMPTS_PER_ADDRESS,
        ];

        foreach ($limits as $key => $attempts) {
            if ($this->limiter->tooManyAttempts($key, $attempts)) {
                return $this->lockedOut($request, $this->limiter->availableIn($key));
            }
        }

        $response = $next($request);

        if ($response->getStatusCode() === Response::HTTP_UNPROCESSABLE_ENTITY) {
            foreach (array_keys($limits) as $key) {
                $this->limiter->hit($key, self::LOCKOUT_SECONDS);
            }
        } elseif ($response->isSuccessful()) {
            $this->limiter->clear($this->accountKey($request));
        }

        return $response;
    }

    private function lockedOut(Request $request, int $seconds): JsonResponse
    {
        return UiView::refused(
            __('auth.throttle', ['seconds' => $seconds]),
            Response::HTTP_TOO_MANY_REQUESTS,
        )->toResponse($request)->withHeaders(['Retry-After' => (string) $seconds]);
    }

    /** Jméno jde do klíče zahašované: klíč cache je `varchar(255)`, jméno omezené není. */
    private function accountKey(Request $request): string
    {
        return 'login:'.sha1(Str::lower($request->string('username')->toString())).'|'.$request->ip();
    }

    private function addressKey(Request $request): string
    {
        return 'login:'.$request->ip();
    }
}
