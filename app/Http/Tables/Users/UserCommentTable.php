<?php

declare(strict_types=1);

namespace App\Http\Tables\Users;

use App\Http\Resources\UserCommentResource;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Member;
use App\Models\User;

/**
 * What a user wrote (legacy `users/show`), newest first. A comment is changed where it was written, which comes with
 * those agendas.
 *
 * @extends Table<User>
 */
final class UserCommentTable extends Table
{
    protected string $key = 'users.comments';

    protected string $translations = 'user_comments';

    protected string $resource = UserCommentResource::class;

    protected array $defaultSort = ['-datetime', '-id'];

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable()->hiddenByDefault(),
            Column::datetime('datetime')->sortable(),
            Column::link('target')->to('members', 'member_id', $this->user->can('viewAny', Member::class)),
            Column::text('text')->searchable('comments.text'),
        ];
    }

    protected function filters(): array
    {
        return [Filter::date('datetime')];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'target')->lines('datetime', 'text');
    }
}
