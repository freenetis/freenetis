<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Actions\ChangePassword;
use App\Http\Controllers\Controller;
use App\Http\Forms\Users\PasswordForm;
use App\Http\Requests\Users\UpdatePasswordRequest;
use App\Http\Resources\FormResource;
use App\Http\Resources\WriteAnswer;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

final class UserPasswordController extends Controller
{
    public function edit(User $user): FormResource
    {
        return FormResource::make(PasswordForm::for($user));
    }

    public function update(UpdatePasswordRequest $request, User $user, ChangePassword $change, #[CurrentUser] User $reader): WriteAnswer
    {
        $password = $request->values()['password'] ?? null;
        $generated = $change->handle(
            $user,
            is_string($password) ? $password : null,
            $reader->is($user) ? $request->session()->getId() : null,
        );

        return WriteAnswer::of($user, (string) __('users.messages.password_changed'))->oneTimePassword($generated);
    }
}
