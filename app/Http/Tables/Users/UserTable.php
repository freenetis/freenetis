<?php

declare(strict_types=1);

namespace App\Http\Tables\Users;

use App\Domain\Users\Queries\UsersOverview;
use App\Http\Resources\ListedUserResource;
use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\App;

/**
 * Every user, read from `UsersOverview`. The name is one column of the full name where legacy showed the name and
 * the surname apart; they stay filters, as the type, birthday and contacts the legacy listing filters by without
 * showing them.
 *
 * @extends Table<null>
 */
final class UserTable extends Table
{
    protected string $key = 'users';

    protected string $translations = 'users';

    protected string $resource = ListedUserResource::class;

    public static function listing(): string
    {
        return User::class;
    }

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::link('full_name')->to('users')->sortable('name_order')->searchable(),
            Column::text('login')->sortable()->searchable()->hideable(),
            Column::link('member_name')->to('members', 'member_id', $this->user->can('viewAny', Member::class))
                ->sortable()->searchable()->hideable(),
        ];
    }

    protected function filters(): array
    {
        $filters = [
            Filter::number('id'),
            Filter::text('name')->negatable(),
            Filter::text('surname')->negatable(),
            Filter::text('login')->negatable(),
            Filter::number('member_id'),
            Filter::text('member_name')->negatable()->emptiable(),
            Filter::select('type')->options(UserKind::class),
            Filter::date('birthday')->emptiable(),
        ];

        foreach (array_keys(UsersOverview::CONTACT_TYPES) as $contact) {
            $filters[] = Filter::text($contact)->negatable()->emptiable()->via(
                static fn (Builder $query, string $operation, array $values) => App::make(UsersOverview::class)
                    ->reachedBy($query, $contact, $operation, $values[0]),
            );
        }

        return $filters;
    }

    protected function archive(): string
    {
        return User::class;
    }

    protected function actions(): array
    {
        return [
            Action::show('users')->can('view'),
            Action::edit('users')->target('page')->can('update'),
            Action::archive('users')->can('delete'),
            Action::restore('users')->can('restore'),
            Action::delete('users')->can('forceDelete'),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'full_name', identifier: 'id')->lines('login', 'member_name');
    }
}
