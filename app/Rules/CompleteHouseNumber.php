<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Addresses\HouseNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class CompleteHouseNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_scalar($value) || ! HouseNumber::isComplete((string) $value)) {
            $fail('addresses.validation.street_number')->translate();
        }
    }
}
