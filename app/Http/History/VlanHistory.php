<?php

declare(strict_types=1);

namespace App\Http\History;

use App\Models\User;

/** Whoever may see a VLAN sees all of it, so its history names every field of its form. */
final class VlanHistory implements History
{
    public function fields(User $reader): array
    {
        return [
            'name' => (string) __('vlans.fields.name'),
            'tag_802_1q' => (string) __('vlans.fields.tag_802_1q'),
            'comment' => (string) __('vlans.fields.comment'),
        ];
    }

    public function value(string $column, mixed $value): string|int|float|bool|null
    {
        return is_scalar($value) ? $value : null;
    }
}
