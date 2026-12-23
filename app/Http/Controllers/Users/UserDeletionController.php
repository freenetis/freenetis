<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Actions\DeleteUser;
use App\Http\Controllers\Controller;
use App\Http\Resources\WriteAnswer;
use App\Models\User;

final class UserDeletionController extends Controller
{
    public function destroy(User $user, DeleteUser $delete): WriteAnswer
    {
        $delete->handle($user);

        return WriteAnswer::withoutRecord((string) __('users.messages.deleted'));
    }
}
