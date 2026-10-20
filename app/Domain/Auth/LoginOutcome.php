<?php

declare(strict_types=1);

namespace App\Domain\Auth;

/**
 * Jak dopadl pokus o přihlášení.
 *
 * Pořadí odpovídá staré verzi (`controllers/login.php`): nejdřív se ověří
 * jméno a heslo, pak zámek člena, pak jednorázové heslo.
 */
enum LoginOutcome
{
    case Ok;
    case InvalidCredentials;
    case MemberLocked;
    case PasswordChangeRequired;
}
