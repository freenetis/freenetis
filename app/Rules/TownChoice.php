<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Addresses\Queries\Places;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A town of ours, or one the search of addresses offered. */
final readonly class TownChoice implements ValidationRule
{
    public function __construct(private Places $places) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->places->chosenTown($value) === null) {
            $fail('addresses.validation.town')->translate();
        }
    }
}
