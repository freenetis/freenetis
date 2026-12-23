<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Actions\DeleteMember;
use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\JsonResponse;

/** Deletes an archived member for good. */
final class MemberDeletionController extends Controller
{
    public function destroy(Member $member, DeleteMember $delete): JsonResponse
    {
        $delete->handle($member);

        return new JsonResponse(['meta' => ['message' => __('members.messages.deleted')]]);
    }
}
