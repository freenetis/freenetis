<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Actions\RestoreUser;
use App\Http\Controllers\Controller;
use App\Http\Resources\WriteAnswer;
use App\Models\User;

final class UserRestorationController extends Controller
{
    public function update(User $user, RestoreUser $restore): WriteAnswer
    {
        $restore->handle($user);

        return WriteAnswer::of($user, (string) __('users.messages.restored'));
    }
}
