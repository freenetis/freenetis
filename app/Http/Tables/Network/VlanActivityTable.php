<?php

declare(strict_types=1);

namespace App\Http\Tables\Network;

use App\Http\Resources\HistoryRowResource;
use App\Http\Tables\Activity\ActivityTable;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Vlan;

/**
 * The history of a VLAN, newest first: who changed what and when, each changed field with its old and new value.
 *
 * @extends Table<Vlan>
 */
final class VlanActivityTable extends Table
{
    protected string $key = 'vlans.activities';

    protected string $translations = 'activities';

    protected string $resource = HistoryRowResource::class;

    protected array $defaultSort = ['-created_at', '-id'];

    protected int $perPage = 10;

    protected array $perPageOptions = [10, 25, 50];

    protected function columns(): array
    {
        return [
            Column::datetime('created_at')->sortable(),
            Column::text('causer_name')->sortable(by: 'causers.surname'),
            Column::badge('event')->options(ActivityTable::events())->sortable(),
            Column::text('changes'),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::date('created_at'),
            Filter::select('event')->options(ActivityTable::events()),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'created_at')->badges('event')->lines('causer_name', 'changes');
    }
}
