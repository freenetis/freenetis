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
    /** Hash hesla, které nikdo nezná — jen aby bylo co ověřovat, když uživatel není. */
    private const string ABSENT_USER = '$2y$12$o2LiPKXCEF6Ar65zdIj1.eCRzo7lAxdnLUyhCH4SD67hEVBkGAYYu';

    public function __invoke(string $login, string $password, ?string $ipAddress): LoginAttempt
    {
        $user = User::query()->where('login', $login)->first();

        if ($user === null) {
            $this->hashAbsentUser($password);

            return LoginAttempt::invalidCredentials();
        }

        if (! Hash::check($password, (string) $user->password)) {
            return LoginAttempt::invalidCredentials();
        }

        $this->upgradeHash($user, $password);

        if ($user->member?->locked === true) {
            return LoginAttempt::memberLocked();
        }

        if ($user->password_is_onetime === true) {
            return LoginAttempt::passwordChangeRequired($user);
        }

        // `IP_address` je `inet NOT NULL` a stará verze jinou možnost nemá:
        // adresu vždycky zná. Vymyslet ji, když ji neznáme my, by znamenalo
        // zápis, který lže; bez adresy se tedy nezapíše nic.
        if ($ipAddress !== null) {
            LoginLog::query()->create([
                'user_id' => $user->id,
                'time' => now(),
                'IP_address' => $ipAddress,
            ]);
        }

        return LoginAttempt::ok($user);
    }

    /**
     * Neexistující jméno musí trvat stejně dlouho jako špatné heslo.
     *
     * Stará verze porovnávala heslo v témže dotazu, takže oba případy
     * trvaly stejně; bcrypt bez uživatele vůbec nepočítá, a z doby odpovědi
     * by tak šlo vyčíst, která přihlašovací jména existují.
     */
    private function hashAbsentUser(string $password): void
    {
        Hash::check($password, self::ABSENT_USER);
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
