<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\AttemptLogin;
use App\Domain\Auth\LoginOutcome;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Přihlášení a odhlášení frontendu.
 *
 * Session je cookie v `web` skupině, takže sem chodí i CSRF; `/app/v1`
 * vrací JSON i u chyb.
 */
class SessionController extends Controller
{
    public function store(LoginRequest $request, AttemptLogin $attempt): JsonResponse
    {
        $result = $attempt(
            $request->string('username')->toString(),
            $request->string('password')->toString(),
            $request->ip(),
        );

        if ($result->outcome === LoginOutcome::PasswordChangeRequired) {
            $request->session()->put('one_time_password_user', $result->user?->id);

            return response()->json(['password_change_required' => true]);
        }

        if ($result->outcome !== LoginOutcome::Ok || ! $result->user instanceof User) {
            return response()->json(['message' => $this->refusal($result->outcome)], 422);
        }

        Auth::login($result->user);
        $request->session()->regenerate();

        return response()->json(['user' => ['id' => $result->user->id]]);
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => __('auth.logged_out')]);
    }

    private function refusal(LoginOutcome $outcome): string
    {
        return $outcome === LoginOutcome::MemberLocked
            ? __('auth.locked')
            : __('auth.failed');
    }
}
