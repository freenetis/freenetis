<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Actions\RestoreMember;
use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\JsonResponse;

/** Brings a refused applicant back with the users archived with them. */
final class MemberRestorationController extends Controller
{
    public function update(Member $member, RestoreMember $restore): JsonResponse
    {
        $restore->handle($member);

        return new JsonResponse(['data' => ['id' => $member->id], 'meta' => ['message' => __('members.messages.restored')]]);
    }
}
