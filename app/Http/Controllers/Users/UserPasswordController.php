<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Actions\ChangePassword;
use App\Http\Controllers\Controller;
use App\Http\Forms\Users\PasswordForm;
use App\Http\Requests\Users\UpdatePasswordRequest;
use App\Http\Resources\FormResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

final class UserPasswordController extends Controller
{
    public function edit(User $user): FormResource
    {
        return FormResource::make(PasswordForm::for($user));
    }

    /** The one-time password is in this answer only, which nobody may keep. */
    public function update(UpdatePasswordRequest $request, User $user, ChangePassword $change, #[CurrentUser] User $reader): JsonResponse
    {
        $password = $request->values()['password'] ?? null;
        $generated = $change->handle(
            $user,
            is_string($password) ? $password : null,
            $reader->is($user) ? $request->session()->getId() : null,
        );

        return new JsonResponse([
            'data' => ['id' => $user->id],
            'meta' => [
                'message' => __('users.messages.password_changed'),
                ...$generated === null ? [] : ['one_time_password' => $generated],
            ],
        ], headers: ['Cache-Control' => 'no-store']);
    }
}
