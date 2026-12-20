<?php

declare(strict_types=1);

namespace App\Domain\Network\Queries;

use App\Models\Device;
use App\Models\Vlan;
use Illuminate\Database\Eloquent\Builder;

/** A device counts once however many of its interfaces carry the VLAN; archived interfaces and devices do not count. */
final class VlansOverview
{
    /** @return Builder<Vlan> */
    public function query(): Builder
    {
        return Vlan::query()
            ->select('vlans.*')
            ->selectSub(
                Device::query()
                    ->selectRaw('COUNT(*)')
                    ->whereHas('ifaces.ifacesVlans', static function (Builder $carried): void {
                        $carried->whereColumn('ifaces_vlans.vlan_id', 'vlans.id');
                    }),
                'devices_count',
            );
    }
}
