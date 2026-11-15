<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A note somebody left on a record, newest first where they are listed.
 *
 * The old version glued the whole thread into one string for a tooltip and
 * sent the rows beside it; a list is what the page draws, so a list is what
 * travels.
 *
 * @mixin Comment
 *
 * @property Comment $resource
 */
final class CommentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'text' => $this->text,
            'datetime' => $this->datetime?->toDateTimeString(),
            'user' => $this->whenLoaded('user', fn (): mixed => $this->user === null ? null : [
                'id' => $this->user->id,
                'name' => trim(($this->user->name ?? '').' '.($this->user->surname ?? '')),
            ]),
        ];
    }
}
