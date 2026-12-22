<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\Queries\Places;
use App\Models\Street;
use App\Models\Town;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** A street the town does not have yet: legacy `Streets_Controller::check_street`. */
final class NewStreet implements DataAwareRule, ValidationRule
{
    /** @var array<array-key, mixed> */
    private array $data = [];

    /** @param  Town|FoundTown|null  $town  null where the form asks for it in `town_id` */
    public function __construct(private readonly Places $places, private readonly Town|FoundTown|null $town) {}

    /** @param  array<array-key, mixed>  $data */
    public function setData(array $data): self
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $chosen = $this->town ?? $this->places->chosenTown($this->data['town_id'] ?? null);
        $town = $chosen instanceof FoundTown ? $this->places->townLike($chosen) : $chosen;

        if (is_string($value) && $town instanceof Town && $this->places->streetLike($town, trim($value)) instanceof Street) {
            $fail('addresses.validation.street_exists')->translate();
        }
    }
}
