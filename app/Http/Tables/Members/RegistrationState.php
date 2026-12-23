<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Models\Enums\Labelled;

/** Whether an application was handed in, as a listing shows it. */
enum RegistrationState: int implements Labelled
{
    case Missing = 0;
    case HandedIn = 1;

    public function label(): string
    {
        return (string) __($this === self::HandedIn ? 'members.registration_states.yes' : 'members.registration_states.no');
    }

    public function tone(): string
    {
        return $this === self::HandedIn ? 'success' : 'danger';
    }
}
