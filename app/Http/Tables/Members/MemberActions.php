<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Tables\Schema\RecordActions;
use App\Models\Member;

/**
 * An action is declared once the form or operation it leads to exists in this backend.
 *
 * @extends RecordActions<Member>
 */
final class MemberActions extends RecordActions
{
    protected string $translations = 'members';

    protected function actions(): array
    {
        return [];
    }
}
