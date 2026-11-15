<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A user as a listing shows them, which is less than a user is.
 *
 * The old grid of a member's users has four columns — id, name, surname,
 * login — and everything else about a user lives behind `users/show`. The
 * kind of user comes along because the page needs it to tell the main user
 * from the rest, which is a distinction the old version draws with an icon.
 *
 * Anything a reader needs a right of its own for — the application password,
 * the user's comment — is not here at all. Those belong to the member's own
 * page, where the right to them is asked with the member.
 *
 * @mixin User
 *
 * @property User $resource
 */
final class UserRowResource extends JsonResource
{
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
        ];
    }
}
