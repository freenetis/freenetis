<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A member's account and what the detail says about it.
 *
 * @mixin Account
 *
 * @property Account $resource
 */
final class AccountResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'balance' => $this->balance,
            'comments_thread_id' => $this->comments_thread_id,
            // Present only when the caller asked for the sum; the page
            // subtracts it from the member's own entrance fee itself.
            'entrance_fee_paid' => $this->whenNotNull($this->resource->getAttribute('entrance_fee_paid')),
            'variable_symbols' => VariableSymbolResource::collection($this->whenLoaded('variableSymbols')),
        ];
    }
}
