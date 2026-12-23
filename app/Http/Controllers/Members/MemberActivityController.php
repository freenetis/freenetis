<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Activity\Queries\ActivityOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Members\MemberActivityTable;
use App\Models\Member;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The history of a member and of what they are to each operator. */
final class MemberActivityController extends Controller
{
    public function index(Request $request, Member $member, ActivityOverview $activities, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = MemberActivityTable::for($user, $member);

        return $table->answer($table->rows($activities->of($member, ...$member->affiliations->all()), $request));
    }
}
