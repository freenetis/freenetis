<?php

declare(strict_types=1);

namespace App\Http\Controllers\Affiliations;

use App\Domain\Members\Actions\ApproveApplicants;
use App\Domain\Members\BulkApproval;
use App\Http\Controllers\Controller;
use App\Http\Forms\Members\BulkApprovalForm;
use App\Http\Requests\Members\ApproveApplicantsRequest;
use App\Http\Requests\Members\CreateApprovalsRequest;
use App\Http\Resources\FormResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/** Several picked applicants become members at once. */
final class ApprovalController extends Controller
{
    public function create(CreateApprovalsRequest $request): JsonResponse
    {
        return $request->inTheirTenant(static fn (): JsonResponse => FormResource::make(BulkApprovalForm::for($request->applicants()))->response());
    }

    public function store(ApproveApplicantsRequest $request, ApproveApplicants $approve, #[CurrentUser] User $user): JsonResponse
    {
        $done = $request->inTheirTenant(static fn (): BulkApproval => $approve->handle(
            $request->picked()->affiliations,
            $request->values(),
            $request->header('X-Confirm'),
            $user,
        ));

        $warnings = [...$done->warnings, ...$request->goneMeanwhile()];

        return new JsonResponse(['meta' => [
            'message' => __('memberships.messages.approved_several', ['approved' => $done->approved, 'selected' => $done->selected]),
            ...$warnings === [] ? [] : ['warnings' => $warnings],
        ]]);
    }
}
