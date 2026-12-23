<?php

declare(strict_types=1);

namespace App\Http\Tables\Network;

use App\Http\Resources\VlanRowResource;
use App\Http\Tables\Schema\Action;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Vlan;

/**
 * Legacy `Vlans_Controller::show_all`, read from `VlansOverview`. The count of devices is a number only: legacy
 * listed their names on hover, hundreds of them for the VLAN nearly every port carries; the detail lists them.
 *
 * @extends Table<null>
 */
final class VlanTable extends Table
{
    protected string $key = 'vlans';

    protected string $translations = 'vlans';

    protected string $resource = VlanRowResource::class;

    protected int $perPage = 50;

    protected array $perPageOptions = [10, 20, 30, 40, 50];

    protected array $defaultSort = ['tag_802_1q', 'id'];

    public static function listing(): string
    {
        return Vlan::class;
    }

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::link('name')->to('vlans')->sortable()->searchable(),
            Column::number('tag_802_1q')->sortable()->searchable(),
            Column::number('devices_count')->sortable()->hideable(),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::number('id'),
            Filter::text('name')->negatable()->offersValues(),
            Filter::number('tag_802_1q')->offersValues(),
        ];
    }

    protected function archive(): string
    {
        return Vlan::class;
    }

    protected function actions(): array
    {
        return [
            Action::create('vlans/create')->after('open_record', 'vlans')->can('create', Vlan::class),
            Action::show('vlans')->can('view'),
            Action::edit('vlans')->can('update'),
            Action::archive('vlans')->can('delete'),
            Action::restore('vlans')->can('restore'),
            Action::delete('vlans')->can('forceDelete'),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'name', identifier: 'id')->lines('tag_802_1q', 'devices_count');
    }
}
