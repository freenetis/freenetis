<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Settings\Settings;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A login name written as the settings of the installation say. */
final class Username implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(app(Settings::class)->string('username_regex'), $value) !== 1) {
            $fail('users.validation.username')->translate();
        }
    }
}
