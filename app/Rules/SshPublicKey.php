<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Devices hand these keys out, so a private one has no place among them. What else is a key the old version does not ask. */
final class SshPublicKey implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && str_contains($value, 'PRIVATE KEY')) {
            $fail('users_keys.validation.private')->translate();
        }
    }
}
