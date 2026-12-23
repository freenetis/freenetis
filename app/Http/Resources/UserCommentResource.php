<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\FormatsMoments;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of `CommentsByUser`: what was written and to what.
 *
 * @property Comment $resource
 */
final class UserCommentResource extends JsonResource
{
    use FormatsMoments, ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $type = $this->resource->getAttribute('target_type');
        $name = $this->resource->getAttribute('target_name');
        $member = $this->resource->getAttribute('target_member_id');
        $key = 'user_comments.targets.'.(is_string($type) ? $type : 'other');

        return [
            'id' => $this->resource->id,
            'datetime' => $this->moment($this->resource->datetime),
            'target' => trim((string) __($key, ['name' => is_string($name) ? $name : ''])),
            'member_id' => is_numeric($member) ? (int) $member : null,
            'text' => $this->resource->text,
            'actions' => $this->actions(),
        ];
    }
}
