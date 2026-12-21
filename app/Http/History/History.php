<?php

declare(strict_types=1);

namespace App\Http\History;

use App\Models\User;

/**
 * What the history of an agenda shows: the columns the reader may see on its records, each with its label and its
 * value as the detail shows it. A column not named here is never shown, its values included.
 */
interface History
{
    /** @return array<string, string> column => label */
    public function fields(User $reader): array;

    public function value(string $column, mixed $value): string|int|float|bool|null;
}
