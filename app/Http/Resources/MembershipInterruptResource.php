<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ListsActions;
use App\Http\Resources\Concerns\ListsColumns;
use App\Models\MembershipInterrupt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The dates come from the fee period the interrupt hangs on.
 *
 * @mixin MembershipInterrupt
 *
 * @property MembershipInterrupt $resource
 */
final class MembershipInterruptResource extends JsonResource
{
    use ListsActions;
    use ListsColumns;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'operator' => $this->when($this->declares('operator'), fn (): mixed => $this->resource->getAttribute('operator')),
            'comment' => $this->comment,
            'end_after_interrupt_end' => (bool) $this->end_after_interrupt_end,
            'from' => $this->whenLoaded('membersFee', fn (): ?string => $this->membersFee?->activation_date?->toDateString()),
            'to' => $this->whenLoaded('membersFee', fn (): ?string => $this->membersFee?->deactivation_date?->toDateString()),
            'actions' => $this->actions(),
        ];
    }
}
