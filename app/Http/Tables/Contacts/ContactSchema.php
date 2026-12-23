<?php

declare(strict_types=1);

namespace App\Http\Tables\Contacts;

use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Icon;
use App\Models\User;

/** The columns and the actions of the contacts of a user, on their page and on that of the member they stand for. */
final class ContactSchema
{
    /** @return list<Column> the value is drawn by the frontend's own cell, which adds the prefix and the flag */
    public static function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::text('type_name')->sortable(by: 'type')->hideable(),
            Column::text('value')->sortable()->searchable(),
            Column::boolean('verify')->sortable()->hideable(),
            Column::text('comment')->hideable(),
        ];
    }

    /** @return list<Action> */
    public static function actions(?User $owner): array
    {
        if (! $owner instanceof User) {
            return [];
        }

        $contacts = "users/{$owner->id}/contacts";

        return [
            Action::create($contacts.'/create')->can('createContact', $owner),
            Action::edit($contacts)->can('update')->beside($owner),
            Action::make('verify')->icon(Icon::Approve)->request('PUT', $contacts.'/{id}/verification')->confirm()->after('reload')
                ->can('verify')->beside($owner),
            Action::delete($contacts, archived: false)->can('delete')->beside($owner),
        ];
    }
}
