<?php

declare(strict_types=1);

namespace App\Http\Controllers\Affiliations;

use App\Domain\Members\Actions\RefuseApplicant;
use App\Http\Controllers\Controller;
use App\Http\Forms\Members\RefusalForm;
use App\Http\Requests\Members\RefuseApplicantRequest;
use App\Http\Resources\FormResource;
use App\Models\Affiliation;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/** An applicant is refused. */
final class AffiliationRefusalController extends Controller
{
    public function create(Affiliation $affiliation): FormResource
    {
        return FormResource::make(RefusalForm::for($affiliation));
    }

    public function store(RefuseApplicantRequest $request, Affiliation $affiliation, RefuseApplicant $refuse, #[CurrentUser] User $user): JsonResponse
    {
        $archived = $refuse->handle($affiliation, $request->note(), $user);

        return new JsonResponse(['meta' => ['message' => __($archived ? 'memberships.messages.refused' : 'memberships.messages.withdrawn')]]);
    }
}
