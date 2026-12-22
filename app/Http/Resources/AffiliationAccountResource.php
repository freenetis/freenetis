<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Account;
use App\Models\Affiliation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An affiliation with no credit account still owes an entrance fee, so the fee stands beside the account.
 *
 * @mixin Affiliation
 *
 * @property Affiliation $resource
 */
final class AffiliationAccountResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'entrance_fee' => $this->entrance_fee,
            'debt_payment_rate' => $this->debt_payment_rate,
            'account' => $this->creditAccount instanceof Account
                ? AccountResource::make($this->creditAccount)
                : null,
        ];
    }
}
