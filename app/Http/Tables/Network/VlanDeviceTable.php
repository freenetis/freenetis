<?php

declare(strict_types=1);

namespace App\Http\Tables\Network;

use App\Http\Resources\VlanDeviceRowResource;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Vlan;

/**
 * The devices on a VLAN (legacy `Vlans_Controller::show`, which did not page them). Devices and addresses are not
 * ported yet, so a row leads nowhere; the frontend opens the ports of a row from the cell of their count.
 *
 * @extends Table<Vlan>
 */
final class VlanDeviceTable extends Table
{
    protected string $key = 'vlans.devices';

    protected string $translations = 'vlan_devices';

    protected string $resource = VlanDeviceRowResource::class;

    protected array $defaultSort = ['ip_address', 'id'];

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::text('name')->sortable()->searchable('devices.name'),
            Column::number('ports_count')->sortable(),
            Column::text('ip_address')->sortable('ip_order')->hideable(),
        ];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'name', identifier: 'id')->lines('ip_address', 'ports_count');
    }
}
