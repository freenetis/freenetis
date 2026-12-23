<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\Actions\RestoreMember;
use App\Http\Controllers\Controller;
use App\Http\Resources\WriteAnswer;
use App\Models\Member;

/** Brings a refused applicant back with the users archived with them. */
final class MemberRestorationController extends Controller
{
    public function update(Member $member, RestoreMember $restore): WriteAnswer
    {
        $restore->handle($member);

        return WriteAnswer::of($member, (string) __('members.messages.restored'));
    }
}
