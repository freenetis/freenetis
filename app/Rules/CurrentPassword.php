<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** The password the user has now; it is not to be guessed here instead of at the login. */
final readonly class CurrentPassword implements ValidationRule
{
    private const int ATTEMPTS = 5;

    private const int SECONDS = 300;

    public function __construct(private User $user, private ?User $reader) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $key = 'current-password:'.($this->reader->id ?? 0).':'.$this->user->id;

        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS)) {
            $fail('users.validation.too_many_passwords')->translate(['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]);

            return;
        }

        if (! is_string($value) || ! Hash::check($value, (string) $this->user->password)) {
            RateLimiter::hit($key, self::SECONDS);
            $fail('users.validation.old_password')->translate();

            return;
        }

        RateLimiter::clear($key);
    }
}
