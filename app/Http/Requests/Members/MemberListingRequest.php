<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Models\Member;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A listing that belongs to one member.
 *
 * All of them are read with the right to the member: they are parts of
 * that page, not agendas of their own. A listing that also waits for a
 * module or a setting says so by overriding `available()`, which answers
 * 403 the way the old version does when the module is off.
 */
abstract class MemberListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $member = $this->route('member');

        return $member instanceof Member
            && $this->available()
            && $this->user()?->can('view', $member) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'per_page' => ['integer', 'min:1', 'max:500'],
        ];
    }

    protected function available(): bool
    {
        return true;
    }
}
