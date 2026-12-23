<?php

declare(strict_types=1);

namespace App\Http\History;

use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;

/** The fields of a user's page; both passwords are said to have changed, never with their value (`Audited`). */
final class UserHistory implements History
{
    /** @var array<int, string|int> */
    private array $members = [];

    public function fields(User $reader): array
    {
        $labels = [
            'login' => __('users.fields.login'),
            'pre_title' => __('users.fields.pre_title'),
            'name' => __('users.fields.name'),
            'middle_name' => __('users.fields.middle_name'),
            'surname' => __('users.fields.surname'),
            'post_title' => __('users.fields.post_title'),
            'birthday' => __('users.fields.birthday'),
            'type' => __('users.fields.type'),
            'member_id' => __('users.fields.member'),
            'password' => __('users.fields.password'),
            'application_password' => __('users.fields.application_password'),
            'comment' => $reader->can('viewAnyComment', User::class) ? __('users.fields.comment') : null,
        ];

        return array_filter($labels, is_string(...));
    }

    public function value(string $column, mixed $value): string|int|float|bool|null
    {
        return match (true) {
            $column === 'type' && is_numeric($value) => UserKind::tryFrom((int) $value)?->label(),
            $column === 'member_id' && is_numeric($value) => $this->members[(int) $value]
                ??= Member::withTrashed()->find((int) $value)?->choiceLabel() ?? (int) $value,
            is_scalar($value) => $value,
            default => null,
        };
    }
}
