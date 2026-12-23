<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\DescribesArchive;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of `UsersOverview`, with the name of the user's member beside the user's own values.
 *
 * @mixin User
 *
 * @property User $resource
 */
final class ListedUserResource extends JsonResource
{
    use DescribesArchive, ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $fullName = $this->resource->getAttribute('full_name');
        $member = $this->resource->getAttribute('member_name');

        return [
            'id' => $this->id,
            'full_name' => is_string($fullName) ? $fullName : '',
            'login' => $this->login,
            'member_id' => $this->member_id,
            'member_name' => is_scalar($member) ? (string) $member : null,
            'archived' => $this->archived($this->resource, $request),
            'actions' => $this->actions(),
        ];
    }
}
