<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ListsActions;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fields behind a right of their own are left to the member's page.
 *
 * @mixin User
 *
 * @property User $resource
 */
final class UserRowResource extends JsonResource
{
    use ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'middle_name' => $this->middle_name,
            'surname' => $this->surname,
            'login' => $this->login,
            'type' => $this->type,
            'type_name' => $this->type->label(),
            'actions' => $this->actions(),
        ];
    }
}
