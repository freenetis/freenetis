<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Account;
use App\Models\CommentsThread;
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
    private function notes(): mixed
    {
        // An account on no thread provably has no notes, which is not the same as "not asked".
        if ($this->comments_thread_id === null) {
            return CommentResource::collection(collect());
        }

        if (! $this->resource->relationLoaded('commentsThread')) {
            return new MissingValue;
        }

        $thread = $this->commentsThread;

        return CommentResource::collection(
            $thread instanceof CommentsThread ? $thread->comments : collect(),
        );
    }

    /** Nothing paid is zero, not null, so the page can subtract it from the fee. */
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
            'comments' => $this->notes(),
        ];
    }
}
