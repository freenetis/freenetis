<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\ChangeOneTimePassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeOneTimePasswordRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * Změna jednorázového hesla.
 *
 * Uživatel u ní **není přihlášený** — v session leží jen povolení heslo
 * změnit, stejně jako `onetime_username` ve staré verzi. Po změně se musí
 * přihlásit znovu.
 */
class OneTimePasswordController extends Controller
{
    public function update(
        ChangeOneTimePasswordRequest $request,
        ChangeOneTimePassword $change,
    ): JsonResponse {
        $userId = $request->session()->get('one_time_password_user');
        $user = User::query()->whereKey($userId)->first();

        if ($user === null || $user->password_is_onetime !== true) {
            return response()->json(['message' => __('auth.denied')], 403);
        }

        $change($user, $request->string('password')->toString());
        $request->session()->forget('one_time_password_user');

        return response()->json(['message' => __('auth.password_changed')]);
    }
}
