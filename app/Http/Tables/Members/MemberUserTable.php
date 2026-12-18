<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Resources\UserRowResource;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Enums\UserKind;
use App\Models\Member;

/**
 * The users of a member.
 *
 * @extends Table<Member>
 */
final class MemberUserTable extends Table
{
    protected string $key = 'members.users';

    protected string $translations = 'users';

    protected string $resource = UserRowResource::class;

    protected array $defaultSort = ['surname', 'id'];

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::text('name')->sortable()->searchable()->hideable(),
            Column::text('middle_name')->searchable()->hideable(),
            Column::text('surname')->sortable()->searchable(),
            Column::text('login')->sortable()->searchable()->hideable(),
            Column::badge('type')->options(UserKind::class)->sortable()->hideable(),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'surname', identifier: 'id')->badges('type')->lines('name', 'login');
    }
}
