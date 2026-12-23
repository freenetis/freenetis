<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Resources\UserRowResource;
use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Enums\UserKind;
use App\Models\Member;

/**
 * The users of a member, read from `UsersOverview`, under one column of their full name.
 *
 * @extends Table<Member>
 */
final class MemberUserTable extends Table
{
    protected string $key = 'members.users';

    protected string $translations = 'users';

    protected string $resource = UserRowResource::class;

    protected int $perPage = 200;

    protected array $perPageOptions = [200, 400, 600, 800, 1000];

    protected array $defaultSort = ['full_name', 'id'];

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::link('full_name')->to('users', allowed: $this->user->can('viewUsers', $this->parent))->sortable('name_order')->searchable(),
            Column::text('login')->sortable()->searchable()->hideable(),
            Column::badge('type')->options(UserKind::class)->sortable()->hideable(),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::create("members/{$this->parent->id}/users/create")->target('page')->can('createUsers', $this->parent),
            Action::show('users')->can('view'),
            Action::edit('users')->target('page')->can('update'),
            Action::archive('users')->can('delete'),
            Action::restore('users')->can('restore'),
            Action::delete('users')->can('forceDelete'),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'full_name', identifier: 'id')->badges('type')->lines('login');
    }
}
