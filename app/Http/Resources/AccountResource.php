<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * A member's account and what the detail says about it.
 *
 * @mixin Account
 *
 * @property Account $resource
 */
final class AccountResource extends JsonResource
{
    /**
     * What was paid towards the entrance fee, as a sum the page can show.
     *
     * A sum over no rows is null, and nothing paid is **zero** — the old
     * version formats it that way (`number_format(..., 2)`), and a page
     * that subtracts it from the member's own fee would otherwise be
     * subtracting nothing from something. The caller puts it there with
     * `withSum`; without it there is nothing to say.
     */
    private function entranceFeePaid(): mixed
    {
        $paid = $this->resource->getAttribute('entrance_fee_paid');

        if ($paid === null && ! array_key_exists('entrance_fee_paid', $this->resource->getAttributes())) {
            return new MissingValue;
        }

        return number_format(is_numeric($paid) ? (float) $paid : 0.0, 2, '.', '');
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'balance' => $this->balance,
            'comments_thread_id' => $this->comments_thread_id,
            'entrance_fee_paid' => $this->entranceFeePaid(),
            'variable_symbols' => VariableSymbolResource::collection($this->whenLoaded('variableSymbols')),
        ];
    }
}
