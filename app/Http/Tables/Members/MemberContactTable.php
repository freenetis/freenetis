<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Resources\ContactResource;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Member;

/**
 * The value is drawn by the frontend's own cell, which adds the country prefix.
 *
 * @extends Table<Member>
 */
final class MemberContactTable extends Table
{
    protected string $key = 'members.contacts';

    protected string $translations = 'contacts';

    protected string $resource = ContactResource::class;

    /** The kind first, then the value as stored: the prefix of a number is not what it sorts by. */
    protected array $defaultSort = ['type_name', 'value', 'id'];

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::text('type_name')->sortable(by: 'type')->hideable(),
            Column::text('value')->sortable()->searchable(),
            Column::text('comment')->hideable(),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'value', identifier: 'id')->lines('type_name', 'comment');
    }
}
