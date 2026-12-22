<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Addresses\Coordinates;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class CoordinatesText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Coordinates::parse($value) instanceof Coordinates) {
            $fail('addresses.validation.gps')->translate();
        }
    }
}
