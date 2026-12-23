<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FormatsMoments;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A note somebody left on a record.
 *
 * @mixin Comment
 *
 * @property Comment $resource
 */
final class CommentResource extends JsonResource
{
    use FormatsMoments;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'text' => $this->text,
            'datetime' => $this->moment($this->datetime),
            'user' => $this->whenLoaded('user', fn (): mixed => $this->user === null ? null : [
                'id' => $this->user->id,
                'name' => trim(($this->user->name ?? '').' '.($this->user->surname ?? '')),
                'may_open' => $request->user()?->can('view', $this->user) === true,
            ]),
        ];
    }
}
