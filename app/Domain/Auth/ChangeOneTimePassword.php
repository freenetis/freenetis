<?php

declare(strict_types=1);

namespace App\Domain\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Nastaví nové heslo uživateli, který se přihlásil jednorázovým, a zruší
 * příznak `password_is_onetime`.
 *
 * Povolení ke změně drží session, ne přihlášení, a platí hodinu jako ve
 * staré verzi (`controllers/login.php:238`): bez toho by cookie na cizím
 * stroji opravňovala k přepisu hesla, dokud session nevyprší.
 *
 * Sílu hesla tu nikdo nehlídá, protože ji nehlídá ani stará verze: pravidlo
 * `strength_checked()` visí na formulářích v `users`, `members`
 * a `registration`, ale `login/change_password` mění heslo rovnou.
 */
final class ChangeOneTimePassword
{
    public const int GRANT_SECONDS = 3600;

    /** @return bool `false` = povolení chybí, propadlo, nebo heslo uživatele není jednorázové */
    public function __invoke(?int $userId, ?int $grantedAt, string $password): bool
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
