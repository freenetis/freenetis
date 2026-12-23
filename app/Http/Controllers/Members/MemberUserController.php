<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Users\Actions\AddUser;
use App\Domain\Users\Queries\UsersOverview;
use App\Http\Controllers\Controller;
use App\Http\Forms\Users\NewUserForm;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Resources\FormResource;
use App\Http\Tables\Members\MemberUserTable;
use App\Models\Member;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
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

    /** The one-time password is in this answer only, which nobody may keep. */
    public function store(StoreUserRequest $request, Member $member, AddUser $add): JsonResponse
    {
        $added = $add->handle($member, $request->values());

        return new JsonResponse([
            'data' => ['id' => $added->user->id],
            'meta' => [
                'message' => __('users.messages.added'),
                ...$added->hasRole ? [] : ['warnings' => [__('members.messages.without_role')]],
                ...$added->oneTimePassword === null ? [] : ['one_time_password' => $added->oneTimePassword],
            ],
        ], 201, ['Cache-Control' => 'no-store']);
    }
}
