<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Domain\Fees\FeeImpact;
use App\Http\Resources\FeeImpactResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The write moves money and the reader has not agreed to it yet. Nothing was saved; the answer says what would
 * change and the token the same write is sent with again (`X-Confirm`, `docs/forms.md`).
 */
final class FeesWouldChange extends HttpException
{
    /** @param  non-empty-list<FeeImpact>  $impacts */
    public function __construct(private readonly array $impacts)
    {
        parent::__construct(409);
    }

    public function render(Request $request): JsonResponse
    {
        return new JsonResponse([
            'message' => __('fees.would_change'),
            'confirm' => [
                'token' => FeeImpact::fingerprint($this->impacts),
                'sections' => array_map(
                    static fn (FeeImpact $impact): array => FeeImpactResource::make($impact)->resolve($request),
                    $this->impacts,
                ),
            ],
        ], 409);
    }
}
