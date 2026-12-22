<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Users\Queries\UsersOverview;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A user the tenant reads, or the one the record already names. */
final readonly class UserChoice implements ValidationRule
{
    public function __construct(private UsersOverview $users, private ?int $current) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        if ($id === false || ($id !== $this->current && ! $this->users->query()->whereKey($id)->exists())) {
            $fail('validation.exists')->translate();
        }
    }
}
