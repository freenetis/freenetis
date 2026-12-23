<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Actions\DeleteUser;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;

final class UserDeletionController extends Controller
{
    public function destroy(User $user, DeleteUser $delete): JsonResponse
    {
        $delete->handle($user);

        return new JsonResponse(['meta' => ['message' => __('users.messages.deleted')]]);
    }
}
