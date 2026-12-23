<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Actions\ArchiveUser;
use App\Domain\Users\Queries\UsersOverview;
use App\Http\Controllers\Controller;
use App\Http\Forms\Users\UserForm;
use App\Http\Requests\Archive\ArchiveRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Resources\FormResource;
use App\Http\Resources\UserPage;
use App\Http\Resources\UserPageResource;
use App\Http\Tables\Users\UserTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Legacy `Users_Controller::show_all` sends the whole row, password hash and plain `application_password`
 * included; the listing sends only what `ListedUserResource` names.
 */
final class UserController extends Controller
{
    public function index(Request $request, UsersOverview $users, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = UserTable::for($user);

        return $table->answer($table->rows($users->query(), $request));
    }

    public function show(User $user, UserPage $page, #[CurrentUser] User $reader): UserPageResource
    {
        return $page->of($user, $reader);
    }

    public function edit(User $user): FormResource
    {
        return FormResource::make(UserForm::for($user));
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $user->update($request->values());

        return new JsonResponse(['data' => ['id' => $user->id], 'meta' => ['message' => __('users.messages.saved')]]);
    }

    public function destroy(ArchiveRequest $request, User $user, ArchiveUser $archive, #[CurrentUser] User $by): JsonResponse
    {
        $archive->handle($user, $by, $request->note());

        return new JsonResponse(['data' => ['id' => $user->id], 'meta' => ['message' => __('users.messages.archived')]]);
    }
}
