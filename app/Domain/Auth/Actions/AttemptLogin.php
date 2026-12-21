<?php

declare(strict_types=1);

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\LoginAttempt;
use App\Models\LoginLog;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Hash;

/**
 * The checks run in the order of the legacy login: a locked member never learns that the password
 * was right, and a one-time password does not sign in, it only entitles to a password change.
 */
final readonly class AttemptLogin
{
    /** A hash of a password nobody knows, so there is something to verify when the user does not exist. */
    private const string ABSENT_USER = '$2y$12$o2LiPKXCEF6Ar65zdIj1.eCRzo7lAxdnLUyhCH4SD67hEVBkGAYYu';

    public function __construct(private Tenancy $tenancy) {}

    public function handle(string $login, string $password, ?string $ipAddress): LoginAttempt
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

        // The member lies in the home tenant, which no context of a guest names.
        if ($this->tenancy->everywhere(static fn () => $user->member()->first())?->locked === true) {
            return LoginAttempt::memberLocked();
        }

        if ($user->password_is_onetime === true) {
            return LoginAttempt::passwordChangeRequired($user);
        }

        // An unknown address is stored as NULL: inventing one would make the log lie, dropping the row would hide the login.
        LoginLog::query()->create([
            'user_id' => $user->id,
            'time' => now(),
            'IP_address' => $ipAddress,
        ]);

        return LoginAttempt::ok($user);
    }

    /** An unknown login must take as long as a wrong password, or the response time tells which logins exist. */
    private function hashAbsentUser(string $password): void
    {
        Hash::check($password, self::ABSENT_USER);
    }

    /** A legacy `sha1` hash is silently replaced by bcrypt on the first successful login. */
    private function upgradeHash(User $user, string $password): void
    {
        if (! Hash::needsRehash((string) $user->password)) {
            return;
        }

        $user->password = Hash::make($password);
        $user->save();
    }
}
