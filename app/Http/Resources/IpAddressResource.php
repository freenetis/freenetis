<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FormatsMoments;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\IpAddress;
use App\Models\Message;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Of several messages on an address the first one the listing loaded is shown.
 *
 * @mixin IpAddress
 *
 * @property IpAddress $resource
 */
final class IpAddressResource extends JsonResource
{
    use FormatsMoments;
    use ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ip_address' => $this->ip_address,
            'redirection' => $this->whenLoaded('messages', fn (): ?array => $this->redirection()),
            'actions' => $this->actions(),
        ];
    }

    /**
     * A message with no kind is no redirection to show.
     *
     * @return array<string, mixed>|null
     */
    private function redirection(): ?array
    {
        $message = $this->messages->first();

        if (! $message instanceof Message) {
            return null;
        }

        $pivot = $message->getRelationValue('pivot');
        $activatedAt = $pivot instanceof Pivot ? $pivot->getAttribute('datetime') : null;

        return [
            'message_id' => $message->id,
            'name' => $message->name,
            'type' => $message->type,
            'activated_at' => $activatedAt instanceof CarbonInterface ? $this->moment($activatedAt) : $activatedAt,
        ];
    }
}
