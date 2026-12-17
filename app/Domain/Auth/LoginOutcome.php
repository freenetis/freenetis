<?php

declare(strict_types=1);

namespace App\Domain\Auth;

/** Checked in the order of the legacy `controllers/login.php`: name and password, then the member's lock, then the one-time password. */
enum LoginOutcome
{
    case Ok;
    case InvalidCredentials;
    case MemberLocked;
    case PasswordChangeRequired;
}
