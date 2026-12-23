<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\DescribesArchive;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of `UsersOverview` on the member's page; fields behind a right of their own are left to the member's page.
 *
 * @mixin User
 *
 * @property User $resource
 */
final class UserRowResource extends JsonResource
{
    use DescribesArchive, ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $fullName = $this->resource->getAttribute('full_name');

        return [
            'id' => $this->id,
            'full_name' => is_string($fullName) ? $fullName : '',
            'login' => $this->login,
            'type' => $this->type,
            'type_name' => $this->type->label(),
            'archived' => $this->archived($this->resource, $request),
            'actions' => $this->actions(),
        ];
    }
}
