<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Users\Queries\UsersOverview;
use App\Http\Controllers\Controller;
use App\Http\Tables\Members\MemberUserTable;
use App\Models\Member;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The users of a member.
 */
final class MemberUserController extends Controller
{
    public function index(Request $request, Member $member, UsersOverview $users, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = MemberUserTable::for($user, $member);

        return $table->answer($table->rows($users->ofMember($member), $request));
    }
}
