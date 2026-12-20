<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\DescribesArchive;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\Vlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Vlan
 *
 * @property Vlan $resource
 */
final class VlanResource extends JsonResource
{
    use DescribesArchive, ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'tag_802_1q' => $this->tag_802_1q,
            'comment' => $this->comment,
            'archived' => $this->archived($this->resource, $request),
            'actions' => $this->actions(),
        ];
    }
}
