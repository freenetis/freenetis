<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Forms\Users\SshKeyForm;
use App\Http\Requests\Users\StoreSshKeyRequest;
use App\Http\Requests\Users\UpdateSshKeyRequest;
use App\Http\Resources\FormResource;
use App\Http\Resources\WriteAnswer;
use App\Http\Tables\Users\UserSshKeyTable;
use App\Models\User;
use App\Models\UsersKey;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class UserSshKeyController extends Controller
{
    public function index(Request $request, User $user, #[CurrentUser] User $reader): AnonymousResourceCollection
    {
        $table = UserSshKeyTable::for($reader, $user);

        return $table->answer($table->rows($user->usersKeys(), $request));
    }

    public function create(User $user): FormResource
    {
        return FormResource::make(SshKeyForm::of(new UsersKey, $user));
    }

    public function store(StoreSshKeyRequest $request, User $user): WriteAnswer
    {
        $key = $user->usersKeys()->create($request->values());

        return WriteAnswer::of($key, (string) __('users_keys.messages.added'))->created();
    }

    public function edit(User $user, UsersKey $sshKey): FormResource
    {
        return FormResource::make(SshKeyForm::of($sshKey, $user));
    }

    public function update(UpdateSshKeyRequest $request, User $user, UsersKey $sshKey): WriteAnswer
    {
        $sshKey->update($request->values());

        return WriteAnswer::of($sshKey, (string) __('users_keys.messages.saved'));
    }

    public function destroy(User $user, UsersKey $sshKey): WriteAnswer
    {
        $sshKey->delete();

        return WriteAnswer::withoutRecord((string) __('users_keys.messages.deleted'));
    }
}
