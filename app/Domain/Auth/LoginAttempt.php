<?php

declare(strict_types=1);

namespace App\Domain\Auth;

use App\Models\User;

/** The user is carried for `PasswordChangeRequired` too: the password change needs them while nobody is signed in. */
final readonly class LoginAttempt
{
    private function __construct(
        public LoginOutcome $outcome,
        public ?User $user,
    ) {}

    public static function ok(User $user): self
    {
        return new self(LoginOutcome::Ok, $user);
    }

    public static function invalidCredentials(): self
    {
        return new self(LoginOutcome::InvalidCredentials, null);
    }

    public static function memberLocked(): self
    {
        return new self(LoginOutcome::MemberLocked, null);
    }

    public static function passwordChangeRequired(User $user): self
    {
        return new self(LoginOutcome::PasswordChangeRequired, $user);
    }
}
