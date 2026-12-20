<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ListsActions;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of `DevicesOnVlan`: the ports of the device that carry the VLAN, by their label, and its lowest address.
 *
 * @mixin Device
 *
 * @property Device $resource
 */
final class VlanDeviceRowResource extends JsonResource
{
    use ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $count = $this->resource->getAttribute('ports_count');
        $listed = $this->resource->getAttribute('ports');
        $ports = is_string($listed) ? json_decode($listed, true) : null;
        $address = $this->resource->getAttribute('ip_address');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'ports_count' => is_numeric($count) ? (int) $count : 0,
            'ports' => is_array($ports) ? array_values(array_map(strval(...), array_filter($ports, is_scalar(...)))) : [],
            'ip_address' => is_string($address) ? $address : null,
            'actions' => $this->actions(),
        ];
    }
}
