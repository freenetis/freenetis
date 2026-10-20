<?php

declare(strict_types=1);

namespace App\Domain\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Nastaví nové heslo uživateli, který se přihlásil jednorázovým, a zruší
 * příznak `password_is_onetime`.
 *
 * Sílu hesla tu nikdo nehlídá, protože ji nehlídá ani stará verze: pravidlo
 * `strength_checked()` visí na formulářích v `users`, `members`
 * a `registration`, ale `login/change_password` mění heslo rovnou. Až budou
 * nastavení (F2.5), přenese se `security_password_length` a `_level` sem
 * i tam.
 */
final class ChangeOneTimePassword
{
    public function __invoke(User $user, string $password): void
    {
        if ($user->password_is_onetime !== true) {
            throw new RuntimeException('Heslo uživatele není jednorázové.');
        }

        $user->password = Hash::make($password);
        $user->password_is_onetime = false;
        $user->save();
    }
}
