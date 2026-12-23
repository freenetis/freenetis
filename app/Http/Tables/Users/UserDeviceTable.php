<?php

declare(strict_types=1);

namespace App\Http\Tables\Users;

use App\Http\Resources\UserDeviceResource;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\User;

/**
 * The devices a user administers or services, two listings of one kind (legacy `users/show`). Devices are not ported
 * yet, so a row leads only to whose the device is; taking a user off a device comes with them.
 *
 * @extends Table<User>
 */
final class UserDeviceTable extends Table
{
    protected string $key = 'users.devices';

    protected string $translations = 'user_devices';

    protected int $perPage = 10;

    protected array $perPageOptions = [10, 40, 70, 100, 130];

    protected string $resource = UserDeviceResource::class;

    protected array $defaultSort = ['name', 'id'];

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::text('name')->sortable()->searchable(),
            Column::link('owner_name')->to('users', 'user_id', $this->user->can('viewAny', User::class))->sortable()->searchable()->hideable(),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'name', identifier: 'id')->lines('owner_name');
    }
}
