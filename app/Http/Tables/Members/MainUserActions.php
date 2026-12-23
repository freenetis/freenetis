<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\RecordActions;
use App\Http\Tables\Users\UserActions;
use App\Models\User;

/**
 * What the card of the main user on the page of their member offers.
 *
 * @extends RecordActions<User>
 */
final class MainUserActions extends RecordActions
{
    protected string $translations = 'users';

    protected function actions(): array
    {
        return [
            Action::show('users')->scope(Action::SCOPE_RECORD)->can('view'),
            ...UserActions::account(),
        ];
    }
}
