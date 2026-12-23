<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ListsActions;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A user on the page of a member. The application password is only offered, it has an address of its own.
 *
 * @mixin User
 *
 * @property User $resource
 */
final class UserResource extends JsonResource
{
    use ListsActions;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $reader = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'middle_name' => $this->middle_name,
            'surname' => $this->surname,
            'pre_title' => $this->pre_title,
            'post_title' => $this->post_title,
            'login' => $this->login,
            'type' => $this->type,
            'member_id' => $this->member_id,
            'birthday' => $this->birthday?->toDateString(),
            'may_view_application_password' => $reader?->can('viewApplicationPassword', $this->resource) === true,
            'comment' => $this->when($reader?->can('viewComment', $this->resource) === true, fn (): ?string => $this->comment),
            'actions' => $this->actions(),
        ];
    }
}
