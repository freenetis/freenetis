<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Addresses\CountryName;
use App\Domain\Contacts\NationalNumbers;
use App\Models\Country;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** A number there is in the country whose prefix stands before it. */
final class PhoneOfCountry implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @param  string  $country  the field the country is chosen in */
    public function __construct(private readonly string $country) {}

    /** @param  array<string, mixed>  $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $id = filter_var($this->data[$this->country] ?? null, FILTER_VALIDATE_INT);
        $country = $id === false ? null : Country::query()->find($id);

        if ($country instanceof Country && (! is_scalar($value) || ! NationalNumbers::fits((string) $value, $country))) {
            $fail('contacts.validation.phone')->translate(['country' => CountryName::of($country), 'code' => trim($country->country_code)]);
        }
    }
}
