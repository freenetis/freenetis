<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * Legacy only compares `password` with `confirm_password` and does not check
 * the strength of a one-time password.
 */
class ChangeOneTimePasswordRequest extends AuthFormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'confirmed'],
        ];
    }
}
