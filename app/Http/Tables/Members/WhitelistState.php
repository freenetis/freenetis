<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Models\Enums\Labelled;

/** Whether a member is left out of redirections and notifications now. */
enum WhitelistState: int implements Labelled
{
    case None = 0;
    case Permanent = 1;
    case Temporary = 2;

    public function label(): string
    {
        return (string) __(match ($this) {
            self::None => 'members.whitelist_states.none',
            self::Permanent => 'members.whitelist_states.permanent',
            self::Temporary => 'members.whitelist_states.temporary',
        });
    }

    public function tone(): ?string
    {
        return match ($this) {
            self::None => null,
            self::Permanent => 'success',
            self::Temporary => 'warning',
        };
    }
}
