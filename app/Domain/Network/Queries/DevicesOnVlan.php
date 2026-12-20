<?php

declare(strict_types=1);

namespace App\Domain\Network\Queries;

use App\Models\Device;
use App\Models\Iface;
use App\Models\IpAddress;
use App\Models\Vlan;
use Illuminate\Database\Eloquent\Builder;

/**
 * Legacy `Vlan_Model::get_devices_of_vlan` takes an arbitrary address of the device through a non-aggregated
 * `GROUP BY`; here it is the lowest one. `ip_order` orders by the address as a value, a device without one first
 * as in MySQL: `0.0.0.0/0` sorts before every address.
 */
final class DevicesOnVlan
{
    /** `Iface_Model::TYPE_PORT` */
    public const int PORT = 3;

    /** @return Builder<Device> */
    public function of(Vlan $vlan, string $portLabel): Builder
    {
        $ports = Iface::query()
            ->whereColumn('ifaces.device_id', 'devices.id')
            ->where('ifaces.type', self::PORT)
            ->whereHas('ifacesVlans', static function (Builder $carried) use ($vlan): void {
                $carried->where('ifaces_vlans.vlan_id', $vlan->id);
            });

        $lowest = IpAddress::query()
            ->join('ifaces', 'ifaces.id', '=', 'ip_addresses.iface_id')
            ->whereColumn('ifaces.device_id', 'devices.id')
            ->whereNull('ifaces.deleted_at')
            ->whereNotNull('ip_addresses.ip_address');

        return Device::query()
            ->select(['devices.id', 'devices.name'])
            ->selectSub((clone $ports)->selectRaw('COUNT(*)'), 'ports_count')
            ->selectSub(
                (clone $ports)->selectRaw(
                    "COALESCE(json_agg(CASE WHEN ifaces.number IS NOT NULL THEN ? || ifaces.number ELSE ifaces.name END ORDER BY ifaces.number, ifaces.id), '[]')",
                    [$portLabel.' '],
                ),
                'ports',
            )
            ->selectSub((clone $lowest)->selectRaw('host(MIN(ip_addresses.ip_address))'), 'ip_address')
            ->selectSub(
                (clone $lowest)->selectRaw("COALESCE(MIN(ip_addresses.ip_address), '0.0.0.0/0'::inet)"),
                'ip_order',
            )
            ->whereHas('ifaces.ifacesVlans', static function (Builder $carried) use ($vlan): void {
                $carried->where('ifaces_vlans.vlan_id', $vlan->id);
            });
    }
}
