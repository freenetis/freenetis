<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * The application password and the comment are asked with the member whose page this is, named by `forMember()`.
 *
 * @mixin User
 */
final class UserResource extends JsonResource
{
    private ?Member $forMember = null;

    public function forMember(Member $member): self
    {
        $this->forMember = $member;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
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
            'application_password' => $this->whenAllowed(
                $request,
                'viewApplicationPassword',
                fn (): mixed => $this->application_password,
            ),
            'comment' => $this->whenAllowed($request, 'viewUserComment', fn (): mixed => $this->comment),
        ];
    }

    /**
     * A field only the policy of the surrounding member may unlock.
     *
     * @param  callable(): mixed  $value
     */
    private function whenAllowed(Request $request, string $ability, callable $value): mixed
    {
        $member = $this->forMember;

        if (! $member instanceof Member) {
            return new MissingValue;
        }

        return $this->when($request->user()?->can($ability, $member) === true, $value);
    }
}
