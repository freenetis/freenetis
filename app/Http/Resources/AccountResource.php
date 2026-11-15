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
    /**
     * The notes left on this account, newest first.
     *
     * An account without a thread has none rather than nothing: the page
     * draws an empty list either way.
     */
    private function notes(): mixed
    {
        // No thread is not the same as "not asked": an account that hangs
        // on none provably has no notes, and the page draws an empty list.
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
            'comments' => $this->notes(),
        ];
    }
}
