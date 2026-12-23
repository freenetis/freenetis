<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Forms\Users\ApplicationPasswordForm;
use App\Http\Requests\Users\UpdateApplicationPasswordRequest;
use App\Http\Resources\FormResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/** The password of the services behind RADIUS, sent only to who asks to see it and never kept. */
final class UserApplicationPasswordController extends Controller
{
    public function show(User $user): JsonResponse
    {
        return new JsonResponse(['data' => ['application_password' => $user->application_password]], headers: ['Cache-Control' => 'no-store']);
    }

    public function edit(User $user): FormResource
    {
        return FormResource::make(ApplicationPasswordForm::for($user));
    }

    public function update(UpdateApplicationPasswordRequest $request, User $user): JsonResponse
    {
        $user->update($request->values());

        return new JsonResponse(['data' => ['id' => $user->id], 'meta' => ['message' => __('users.messages.application_password_changed')]]);
    }
}
