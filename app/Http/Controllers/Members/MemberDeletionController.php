<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Actions\DeleteMember;
use App\Http\Controllers\Controller;
use App\Http\Resources\WriteAnswer;
use App\Models\Member;

/** Deletes an archived member for good. */
final class MemberDeletionController extends Controller
{
    public function destroy(Member $member, DeleteMember $delete): WriteAnswer
    {
        $delete->handle($member);

        return WriteAnswer::withoutRecord((string) __('members.messages.deleted'));
    }
}
