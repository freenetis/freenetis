<?php

declare(strict_types=1);

namespace App\Http\Controllers\Affiliations;

use App\Domain\Fees\Queries\AdditionalPayment;
use App\Http\Controllers\Controller;
use App\Models\Affiliation;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The payment the approval form offers once the entrance date is chosen. */
final class AdditionalPaymentController extends Controller
{
    public function show(Request $request, Affiliation $affiliation, AdditionalPayment $payment): JsonResponse
    {
        $request->validate(['entrance_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']]);

        return new JsonResponse(['value' => (float) $payment->of($affiliation, CarbonImmutable::parse($request->string('entrance_date')->toString())), 'notice' => null]);
    }
}
