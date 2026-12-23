<?php

declare(strict_types=1);

namespace App\Http\Tables\Users;

use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\ActionSection;
use App\Http\Tables\Schema\Icon;
use App\Http\Tables\Schema\RecordActions;
use App\Models\User;

/**
 * What the page of a user offers.
 *
 * @extends RecordActions<User>
 */
final class UserActions extends RecordActions
{
    protected string $translations = 'users';

    protected function actions(): array
    {
        return [
            ...self::account(),
            Action::archive('users')->scope(Action::SCOPE_RECORD)->can('delete')
                ->after(...$this->user->can('viewTrashed', User::class) ? ['reload'] : ['open_listing', 'users']),
            Action::restore('users')->scope(Action::SCOPE_RECORD)->can('restore'),
            Action::delete('users')->scope(Action::SCOPE_RECORD)->after('open_listing', 'users')->can('forceDelete'),
        ];
    }

    /** @return list<Action> what the main user's card on the page of their member offers too */
    public static function account(): array
    {
        return [
            Action::edit('users')->scope(Action::SCOPE_RECORD)->target('page')->prominent()->can('update'),
            Action::make('change_password')->icon(Icon::Password)->section(ActionSection::Access)->scope(Action::SCOPE_RECORD)
                ->form('users/{id}/password/edit')->target('dialog')->can('editPassword'),
            Action::make('change_application_password')->icon(Icon::Password)->section(ActionSection::Access)->scope(Action::SCOPE_RECORD)
                ->form('users/{id}/application-password/edit')->target('dialog')->after('reload')->can('editApplicationPassword'),
        ];
    }
}
