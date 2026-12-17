<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\Actions\ChangeOneTimePassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeOneTimePasswordRequest;
use App\Ui\Envelope\UiView;
use Illuminate\Http\JsonResponse;

/**
 * The user is not signed in here: the session only holds the permission to
 * change the password, like the legacy `onetime_username`. They sign in again
 * afterwards.
 */
class OneTimePasswordController extends Controller
{
    public function update(ChangeOneTimePasswordRequest $request, ChangeOneTimePassword $change): JsonResponse|UiView
    {
        $changed = $change->handle(
            $this->stored($request, 'one_time_password_user'),
            $this->stored($request, 'one_time_password_at'),
            $request->string('password')->toString(),
        );

        if (! $changed) {
            return UiView::refused(__('auth.denied'), 403);
        }

        $request->session()->forget(['one_time_password_user', 'one_time_password_at']);

        return response()->json(['message' => __('auth.password_changed')]);
    }

    private function stored(ChangeOneTimePasswordRequest $request, string $key): ?int
    {
        $value = $request->session()->get($key);

        return is_int($value) ? $value : null;
    }
}
