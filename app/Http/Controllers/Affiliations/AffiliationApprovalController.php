<?php

declare(strict_types=1);

namespace App\Http\Controllers\Affiliations;

use App\Domain\Members\Actions\ApproveApplicant;
use App\Http\Controllers\Controller;
use App\Http\Forms\Members\ApprovalForm;
use App\Http\Requests\Members\ApproveApplicantRequest;
use App\Http\Resources\FormResource;
use App\Http\Resources\WriteAnswer;
use App\Models\Affiliation;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

/** An applicant becomes a member. */
final class AffiliationApprovalController extends Controller
{
    public function create(Affiliation $affiliation): FormResource
    {
        return FormResource::make(ApprovalForm::for($affiliation));
    }

    public function store(ApproveApplicantRequest $request, Affiliation $affiliation, ApproveApplicant $approve, #[CurrentUser] User $user): WriteAnswer
    {
        $hasRole = $approve->handle($affiliation, $request->values(), $request->header('X-Confirm'), $user);

        return WriteAnswer::ofMember($affiliation, (string) __('memberships.messages.approved'))
            ->warnings($hasRole ? [] : [(string) __('members.messages.without_role')]);
    }
}
