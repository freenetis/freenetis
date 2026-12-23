<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\ActionSection;
use App\Http\Tables\Schema\Icon;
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
        return [
            Action::edit('members')->scope(Action::SCOPE_RECORD)->target('page')->prominent()->can('update'),
            Action::make('notification_settings')->icon(Icon::Notifications)->section(ActionSection::Record)->scope(Action::SCOPE_RECORD)
                ->form('members/{id}/notification-settings/edit')->target('dialog')->after('reload')->can('editNotificationSettings'),
            Action::make('add_affiliation')->icon(Icon::Add)->section(ActionSection::Membership)->scope(Action::SCOPE_RECORD)
                ->form('members/{id}/affiliations/create')->target('dialog')->after('reload')->can('createAffiliation'),
            Action::restore('members')->scope(Action::SCOPE_RECORD)->can('restore'),
            Action::delete('members')->scope(Action::SCOPE_RECORD)->after('open_listing', 'members')->can('forceDelete'),
        ];
    }
}
