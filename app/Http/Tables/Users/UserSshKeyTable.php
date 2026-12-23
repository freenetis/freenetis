<?php

declare(strict_types=1);

namespace App\Http\Tables\Users;

use App\Http\Resources\SshKeyResource;
use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\User;

/** @extends Table<User> */
final class UserSshKeyTable extends Table
{
    protected string $key = 'users.ssh-keys';

    protected string $translations = 'users_keys';

    protected string $resource = SshKeyResource::class;

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::text('key')->searchable(),
        ];
    }

    protected function actions(): array
    {
        $keys = "users/{$this->parent->id}/ssh-keys";

        return [
            Action::create($keys.'/create')->can('createKey', $this->parent),
            Action::edit($keys)->can('update')->beside($this->parent),
            Action::delete($keys, archived: false)->can('delete')->beside($this->parent),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'key', identifier: 'id');
    }
}
