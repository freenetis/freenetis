<?php

declare(strict_types=1);

namespace App\Domain\Auth;

use App\Models\User;

/**
 * Výsledek pokusu o přihlášení i s uživatelem, pokud se našel.
 *
 * Uživatel je k dispozici i u `PasswordChangeRequired`, protože změna
 * jednorázového hesla ho potřebuje, aniž by byl kdokoliv přihlášený.
 */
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
