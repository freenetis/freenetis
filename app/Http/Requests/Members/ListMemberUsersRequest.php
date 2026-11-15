<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Listing the users of one member.
 *
 * The right is the member's own: these users are part of that page, not an
 * agenda of their own. What a reader then sees of each user is decided by
 * the resource, field by field.
 */
final class ListMemberUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $member = $this->route('member');

        return $member instanceof Member && $this->user()?->can('view', $member) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'per_page' => ['integer', 'min:1', 'max:500'],
        ];
    }
}
