<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Actions\AddAffiliation;
use App\Domain\Members\Queries\NewMembers;
use App\Http\Controllers\Controller;
use App\Http\Forms\Members\NewAffiliationForm;
use App\Http\Requests\Members\StoreAffiliationRequest;
use App\Http\Resources\FormResource;
use App\Models\Member;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** A member is affiliated with another operator of their tenant. */
final class MemberAffiliationController extends Controller
{
    public function create(Request $request, Member $member, NewMembers $members): FormResource
    {
        $draft = $members->another($member, $request->query('operator') === null ? null : $request->integer('operator'));

        return FormResource::make(NewAffiliationForm::for($draft ?? $member));
    }

    public function store(StoreAffiliationRequest $request, Member $member, AddAffiliation $add, #[CurrentUser] User $user): JsonResponse
    {
        $add->handle($member, $request->draft(), $request->values(), $request->header('X-Confirm'), $user);

        return new JsonResponse(['data' => ['id' => $member->id], 'meta' => ['message' => __('memberships.messages.affiliated_now')]], 201);
    }
}
