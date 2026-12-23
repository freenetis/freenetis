<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A password rated as the legacy `valid::password_rating()` does; the frontend rates it alike in `passwordStrength.ts`. */
final readonly class StrongPassword implements ValidationRule
{
    public function __construct(private int $shortest, private int $level) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $this->rate($value) < $this->level) {
            $fail('users.validation.weak_password')->translate();
        }
    }

    /** 0 too short, 1 very weak, 2 weak, 3 good, 4 strong. */
    private function rate(string $password): int
    {
        if (mb_strlen($password) < $this->shortest) {
            return 0;
        }

        if (preg_match('/^(.)\1+$/su', $password) === 1) {
            return 1;
        }

        // A capital at the start does not count.
        $kinds = count(array_filter([
            preg_match('/[a-z]/', $password),
            preg_match('/[A-Z]/', lcfirst($password)),
            preg_match('/\d/', $password),
        ]));
        $letters = preg_match('/[a-zA-Z]/', lcfirst($password)) === 1;

        return match (true) {
            preg_match('/[^a-zA-Z0-9]/', $password) === 1, $kinds === 3, $letters && preg_match('/\d.*\d/s', $password) === 1 => 4,
            $kinds === 2 => 3,
            default => 2,
        };
    }
}
