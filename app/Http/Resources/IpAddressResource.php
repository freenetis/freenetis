<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\IpAddress;
use App\Models\Message;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An address of a member, and the redirection standing on it.
 *
 * An address can carry several messages. The old version grouped by the
 * address and showed whichever one the database handed it; the winner here
 * is named by the order the listing loads them in — the message that
 * cancels itself, and of those the oldest.
 *
 * @mixin IpAddress
 *
 * @property IpAddress $resource
 */
final class IpAddressResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ip_address' => $this->ip_address,
            'redirection' => $this->whenLoaded('messages', fn (): ?array => $this->redirection()),
        ];
    }

    /**
     * The redirection standing on the address, or nothing when there is
     * none. `type` is what says which kind of message it is, and a page
     * with no kind has no redirection to show.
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
            'activated_at' => $activatedAt instanceof CarbonInterface
                ? $activatedAt->toDateTimeString()
                : $activatedAt,
        ];
    }
}
