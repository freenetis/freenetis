<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Users\Actions\AddUser;
use App\Domain\Users\Queries\UsersOverview;
use App\Http\Controllers\Controller;
use App\Http\Forms\Users\NewUserForm;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Resources\FormResource;
use App\Http\Resources\WriteAnswer;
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

    public function create(Member $member): FormResource
    {
        return FormResource::make(NewUserForm::of($member));
    }

    public function store(StoreUserRequest $request, Member $member, AddUser $add): WriteAnswer
    {
        $added = $add->handle($member, $request->values());

        return WriteAnswer::of($added->user, (string) __('users.messages.added'))
            ->warnings($added->hasRole ? [] : [(string) __('members.messages.without_role')])
            ->oneTimePassword($added->oneTimePassword)
            ->created();
    }
}
