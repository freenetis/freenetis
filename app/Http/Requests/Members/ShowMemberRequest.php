<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reading one member.
 *
 * The request carries no input, so it declares no rules — it is here for
 * `authorize()`, which runs before the controller and answers with the
 * policy. `members.view.own` is the reason the record has to be part of the
 * question: the old version passed the member id beside the right and it
 * could be left out, which is how half the detail used to disappear.
 */
final class ShowMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $member = $this->route('member');

        return $member instanceof Member && $this->user()?->can('view', $member) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }
}
