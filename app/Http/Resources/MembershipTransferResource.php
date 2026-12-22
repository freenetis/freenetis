<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\MembershipTransfer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A membership that moved from one member to another.
 *
 * @mixin MembershipTransfer
 */
final class MembershipTransferResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'from_member' => $this->whenLoaded('fromAffiliation', fn (): array => [
                'id' => $this->fromAffiliation?->member?->id,
                'name' => $this->fromAffiliation?->member?->name,
            ]),
            'to_member' => $this->whenLoaded('toAffiliation', fn (): array => [
                'id' => $this->toAffiliation?->member?->id,
                'name' => $this->toAffiliation?->member?->name,
            ]),
        ];
    }
}
