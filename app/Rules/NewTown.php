<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\Queries\Places;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** A town we do not have yet: legacy `Towns_Controller::check_town`. */
final class NewTown implements DataAwareRule, ValidationRule
{
    /** @var array<array-key, mixed> */
    private array $data = [];

    public function __construct(private readonly Places $places) {}

    /** @param  array<array-key, mixed>  $data */
    public function setData(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $text = fn (string $field): string => is_scalar($this->data[$field] ?? null) ? trim((string) $this->data[$field]) : '';

        if (is_string($value) && $this->places->hasTown(new FoundTown($text('zip_code'), $value, $text('quarter')))) {
            $fail('addresses.validation.town_exists')->translate();
        }
    }
}
