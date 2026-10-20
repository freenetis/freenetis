<?php

declare(strict_types=1);

namespace App\Domain\Auth;

use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Ověří přihlašovací údaje a rozhodne, co se má stát dál.
 *
 * Drží pořadí staré verze (`controllers/login.php:52`), protože se liší
 * tím, co uživatel uvidí: zamčený člen se nedozví, že heslo bylo správně,
 * a jednorázové heslo nepřihlašuje — jen opravňuje ke změně hesla.
 *
 * O samotné přihlášení ani o session se nestará; to patří k HTTP.
 */
final class AttemptLogin
{
    public function __invoke(string $login, string $password, ?string $ipAddress): LoginAttempt
    {
        $user = User::query()->where('login', $login)->first();

        if ($user === null || ! Hash::check($password, (string) $user->password)) {
            return LoginAttempt::invalidCredentials();
        }

        $this->upgradeHash($user, $password);

        if ($user->member?->locked === true) {
            return LoginAttempt::memberLocked();
        }

        if ($user->password_is_onetime === true) {
            return LoginAttempt::passwordChangeRequired($user);
        }

        LoginLog::query()->create([
            'user_id' => $user->id,
            'time' => now(),
            'IP_address' => $ipAddress,
        ]);

        return LoginAttempt::ok($user);
    }

    /** Staré `sha1` se při prvním úspěšném přihlášení tiše přepíše na bcrypt. */
    private function upgradeHash(User $user, string $password): void
    {
        if (! Hash::needsRehash((string) $user->password)) {
            return;
        }

        $user->password = Hash::make($password);
        $user->save();
    }
}
