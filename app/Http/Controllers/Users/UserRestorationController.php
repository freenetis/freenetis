<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Actions\RestoreUser;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;

final class UserRestorationController extends Controller
{
    public function update(User $user, RestoreUser $restore): JsonResponse
    {
        $restore->handle($user);

        return new JsonResponse(['data' => ['id' => $user->id], 'meta' => ['message' => __('users.messages.restored')]]);
    }
}
