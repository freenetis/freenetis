<?php

declare(strict_types=1);

namespace App\Http\Controllers\Affiliations;

use App\Domain\Members\Queries\NextSequenceNumber;
use App\Http\Controllers\Controller;
use App\Models\Affiliation;
use App\Models\Enums\SequenceKind;
use App\Models\Sequence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The number the member's form offers once a sequence is chosen. */
final class SequenceNumberController extends Controller
{
    public function show(Request $request, Affiliation $affiliation, NextSequenceNumber $next): JsonResponse
    {
        $sequence = Sequence::query()
            ->where('operator_id', $affiliation->operator_id)
            ->where('type', SequenceKind::Member)
            ->find($request->integer('sequence'));
        $number = $sequence instanceof Sequence ? $next->of($sequence, $affiliation) : null;

        return new JsonResponse(['value' => $number, 'notice' => $number === null ? __('members.sequence_exhausted') : null]);
    }
}
