<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ListsActions;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of `DevicesOfUser`.
 *
 * @property Device $resource
 */
final class UserDeviceResource extends JsonResource
{
    use ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $owner = $this->resource->getAttribute('owner_name');

        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'user_id' => $this->resource->user_id,
            'owner_name' => is_string($owner) ? $owner : null,
            'actions' => $this->actions(),
        ];
    }
}
