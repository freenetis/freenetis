<?php

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * Legacy has no rule on the login form; requiring both fields is the only
 * addition, because an empty query has nothing to look up.
 */
class LoginRequest extends AuthFormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }
}
