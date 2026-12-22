<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Affiliation;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nobody entered before the operator was founded, or a hundred years ago where that is not known; the day the
 * affiliation already has stands.
 */
final readonly class SinceFounded implements ValidationRule
{
    private const int YEARS = 100;

    public function __construct(private Affiliation $affiliation) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $founded = $this->affiliation->operator?->founded_on?->toDateString();
        $earliest = $founded ?? now()->subYears(self::YEARS)->toDateString();

        if (! is_string($value) || $value >= $earliest || $value === $this->affiliation->entrance_date?->toDateString()) {
            return;
        }

        $fail($founded === null ? 'members.validation.too_long_ago' : 'members.validation.before_founded')
            ->translate(['date' => CarbonImmutable::parse($earliest)->isoFormat('l')]);
    }
}
