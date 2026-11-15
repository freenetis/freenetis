<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Models\Member;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A listing that belongs to one member.
 *
 * All of them are read with the right to the member: they are parts of
 * that page, not agendas of their own.
 *
 * A listing that waits for a module or a setting says so by overriding
 * `unavailable()`, and the sentence it returns is what the reader is told.
 * The old version answers that case with a line of its own rather than a
 * bare refusal, and "this installation does not keep tickets" is a
 * different thing from "you may not see this".
 */
abstract class MemberListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $member = $this->route('member');

        if (! $member instanceof Member) {
            return false;
        }

        // Every right comes first and the module second: the sentence about
        // the installation is told to a reader who would have been allowed
        // to see the listing, otherwise a bare refusal would be the answer
        // to one question and this sentence the answer to another. A
        // listing that asks for a right of its own asks it here, for the
        // same reason.
        if ($this->user()?->can('view', $member) !== true || ! $this->permitted()) {
            return false;
        }

        $unavailable = $this->unavailable();

        if ($unavailable !== null) {
            throw new AuthorizationException($unavailable);
        }

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'per_page' => ['integer', 'min:1', 'max:500'],
        ];
    }

    /** Why this listing is not here at all, or null when it is. */
    protected function unavailable(): ?string
    {
        return null;
    }

    /**
     * A right this listing asks for beyond the right to the member.
     *
     * Asked before `unavailable()`, so a reader who may not see the
     * listing at all is not told which modules the installation runs.
     */
    protected function permitted(): bool
    {
        return true;
    }
}
