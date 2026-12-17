<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * The main user of a member, or another one (`User_Model`).
 */
enum UserKind: int implements Labelled
{
    case MainUser = 1;
    case Other = 2;

    public function label(): string
    {
        return (string) __($this === self::MainUser ? 'users.kinds.main_user' : 'users.kinds.other');
    }

    public function tone(): ?string
    {
        return null;
    }
}
