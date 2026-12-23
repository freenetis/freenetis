<?php

declare(strict_types=1);

namespace App\Http\Controllers\Affiliations;

use App\Domain\Members\Actions\EndMembership;
use App\Http\Controllers\Controller;
use App\Http\Forms\Members\TerminationForm;
use App\Http\Requests\Members\EndMembershipRequest;
use App\Http\Resources\FormResource;
use App\Models\Affiliation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/** A membership gets its last day. */
final class AffiliationTerminationController extends Controller
{
    public function create(Affiliation $affiliation): FormResource
    {
        return FormResource::make(TerminationForm::for($affiliation));
    }

    public function store(EndMembershipRequest $request, Affiliation $affiliation, EndMembership $end, #[CurrentUser] User $user): JsonResponse
    {
        $leaving = CarbonImmutable::parse($request->string('leaving_date')->toString());
        $end->handle($affiliation, $leaving, $request->header('X-Confirm'), $user->id);

        $member = $affiliation->refresh()->member;

        return new JsonResponse(['data' => ['id' => $affiliation->member_id], 'meta' => [
            'message' => $leaving->lessThan(CarbonImmutable::today())
                ? __('memberships.messages.'.($affiliation->isCustomer() ? 'relation_ended' : 'ended'))
                : __('memberships.messages.'.($affiliation->isCustomer() ? 'relation_end_planned' : 'end_planned'), ['date' => $leaving->isoFormat('l')]),
            ...$member?->isFormer() === true && $member->locked !== true ? ['warnings' => [__('memberships.messages.not_locked')]] : [],
        ]]);
    }
}
