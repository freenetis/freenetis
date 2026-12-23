<?php

declare(strict_types=1);

namespace App\Http\History;

use App\Models\User;

final class UsersKeyHistory implements History
{
    public function fields(User $reader): array
    {
        return ['key' => (string) __('users_keys.fields.key')];
    }

    public function value(string $column, mixed $value): string|int|float|bool|null
    {
        return is_scalar($value) ? $value : null;
    }
}
