<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Addresses\Queries\Places;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** A street of the town chosen in another field, or one the search of addresses offered with it. */
final class StreetChoice implements DataAwareRule, ValidationRule
{
    /** @var array<array-key, mixed> */
    private array $data = [];

    /** @param  list<array{string, string}>  $stored  a town and a street, allowed even where the street is of another town */
    public function __construct(private readonly Places $places, private readonly string $townField, private readonly array $stored = []) {}

    /** @param  array<array-key, mixed>  $data */
    public function setData(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $chosen = $this->data[$this->townField] ?? null;

        if (is_scalar($value) && is_scalar($chosen) && in_array([(string) $chosen, (string) $value], $this->stored, true)) {
            return;
        }

        $town = $this->places->chosenTown($chosen);

        if ($town !== null && $this->places->chosenStreet($value, $town) === null) {
            $fail('addresses.validation.street')->translate();
        }
    }
}
