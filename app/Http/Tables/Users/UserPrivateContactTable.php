<?php

declare(strict_types=1);

namespace App\Http\Tables\Users;

use App\Http\Resources\PrivateContactResource;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\User;

/** @extends Table<User> */
final class UserPrivateContactTable extends Table
{
    protected string $key = 'users.private-contacts';

    protected string $translations = 'private_contacts';

    protected string $resource = PrivateContactResource::class;

    protected array $defaultSort = ['description', 'id'];

    protected function columns(): array
    {
        return [
            Column::text('description')->sortable()->searchable('private_users_contacts.description'),
            Column::text('type_name')->sortable(by: 'type')->hideable(),
            Column::text('value')->sortable()->searchable(),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'description', identifier: 'id')->lines('type_name', 'value');
    }
}
