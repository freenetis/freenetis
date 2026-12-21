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

    private bool $sections = false;

    /** The detail says which of its parts the reader may open; a write answers without them. */
    public function withSections(): static
    {
        $this->sections = true;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'tag_802_1q' => $this->tag_802_1q,
            'comment' => $this->comment,
            'archived' => $this->archived($this->resource, $request),
            'sections' => $this->when($this->sections, fn (): array => [
                'devices' => true,
                'activities' => $request->user()?->can('viewHistory', $this->resource) === true,
            ]),
            'actions' => $this->actions(),
        ];
    }
}
