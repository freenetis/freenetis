<?php

declare(strict_types=1);

namespace App\Domain\Network\Queries;

use App\Models\Vlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;

/**
 * VLANy s počtem zařízení, která na nich mají rozhraní, a jejich jmény —
 * `Vlan_Model::get_all_vlans` staré verze.
 *
 * `GROUP_CONCAT` je v Postgresu `string_agg`; jména jdou podle abecedy,
 * protože MySQL pořadí neslibovalo žádné.
 */
final class VlansOverview
{
    /** @return Builder<Vlan> */
    public function query(): Builder
    {
        return Vlan::query()
            ->select('vlans.*')
            ->selectRaw('COUNT(DISTINCT devices.id) AS devices_count')
            ->selectRaw("string_agg(DISTINCT devices.name, ', ' || chr(10) ORDER BY devices.name) AS devices")
            ->leftJoin('ifaces_vlans', 'ifaces_vlans.vlan_id', '=', 'vlans.id')
            ->leftJoin('ifaces', 'ifaces.id', '=', 'ifaces_vlans.iface_id')
            ->leftJoin('devices', static function (JoinClause $join): void {
                $join->on('devices.id', '=', 'ifaces.device_id')->whereNull('devices.deleted_at');
            })
            ->groupBy('vlans.id');
    }
}
