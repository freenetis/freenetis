<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Dashboard\Placement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A widget the reader has on the dashboard, in their order, with the address its data loads from on its own.
 *
 * @property Placement $resource
 */
final class DashboardWidgetResource extends JsonResource
{
    /** @return array{id: string, kind: string, source: string, hidden: bool} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->widget->id,
            'kind' => $this->resource->widget->kind,
            'source' => 'dashboard/widgets/'.$this->resource->widget->id,
            'hidden' => $this->resource->hidden,
        ];
    }
}
