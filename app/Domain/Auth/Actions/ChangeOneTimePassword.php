<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * The grant to change the password lasts an hour, as in the legacy app: without the limit a cookie
 * left on a foreign machine could rewrite the password for as long as the session lives.
 * Password strength is not checked because the legacy `login/change_password` does not check it either.
 */
final class ChangeOneTimePassword
{
    public const int GRANT_SECONDS = 3600;

    /** @return bool `false` when the grant is missing or expired, or the user's password is not one-time */
    public function handle(?int $userId, ?int $grantedAt, string $password): bool
    {
        if ($userId === null || $grantedAt === null) {
            return false;
        }

        if ($grantedAt < now()->getTimestamp() - self::GRANT_SECONDS) {
            return false;
        }

        $user = User::query()->whereKey($userId)->first();

        if ($user === null || $user->password_is_onetime !== true) {
            return false;
        }

        $user->password = Hash::make($password);
        $user->password_is_onetime = false;
        $user->save();

        return true;
    }
}
