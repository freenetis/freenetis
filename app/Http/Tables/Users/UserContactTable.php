<?php

declare(strict_types=1);

namespace App\Http\Tables\Users;

use App\Http\Resources\ContactResource;
use App\Http\Tables\Contacts\ContactSchema;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\User;

/** @extends Table<User> */
final class UserContactTable extends Table
{
    protected string $key = 'users.contacts';

    protected string $translations = 'contacts';

    protected string $resource = ContactResource::class;

    protected array $defaultSort = ['type_name', 'value', 'id'];

    protected function columns(): array
    {
        return ContactSchema::columns();
    }

    protected function actions(): array
    {
        return ContactSchema::actions($this->parent);
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'value', identifier: 'id')->lines('type_name', 'verify', 'comment');
    }
}
