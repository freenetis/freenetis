<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Member;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A member of the tenant who is not archived, or the one the record already names. */
final readonly class MemberChoice implements ValidationRule
{
    public function __construct(private ?int $current) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        if ($id === false || ($id !== $this->current && ! Member::query()->whereKey($id)->exists())) {
            $fail('validation.exists')->translate();
        }
    }
}
