<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

/**
 * A user as another page shows them.
 *
 * Two fields are not the reader's by default. The application password is
 * stored in the clear — the old version shows it to whoever may see it and
 * the import cannot invent a hash for it — so it only travels when the
 * policy says so. The password hash never leaves at all; `$hidden` on the
 * model is what keeps it out, this resource never names it.
 *
 * The right to both is asked with the **member whose page this is**, not
 * with this user's own member, because that is the question the old
 * version asks (`members.php:2390`). `forMember()` is how the page says
 * which member that is; without it neither field is sent.
 *
 * @mixin User
 */
final class UserResource extends JsonResource
{
    private ?Member $forMember = null;

    /** @var array<string, bool> */
    private array $abilities = [];

    /**
     * @param  array<string, bool>  $abilities
     */
    public function forMember(Member $member, array $abilities = []): self
    {
        $this->forMember = $member;
        $this->abilities = $abilities;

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
            'abilities' => $this->when($this->abilities !== [], $this->abilities),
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
