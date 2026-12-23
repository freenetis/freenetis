<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Queries\NextSequenceNumber;
use App\Http\Controllers\Controller;
use App\Models\Enums\SequenceKind;
use App\Models\Operator;
use App\Models\Sequence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The number offered to a new member of an operator once a sequence is chosen. */
final class OperatorSequenceNumberController extends Controller
{
    public function show(Request $request, Operator $operator, NextSequenceNumber $next): JsonResponse
    {
        $sequence = $operator->sequences()->where('type', SequenceKind::Member)->find($request->integer('sequence'));
        $number = $sequence instanceof Sequence ? $next->of($sequence) : null;

        return new JsonResponse(['value' => $number, 'notice' => $number === null ? __('members.sequence_exhausted') : null]);
    }
}
