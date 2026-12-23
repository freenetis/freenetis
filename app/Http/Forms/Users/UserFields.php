<?php

declare(strict_types=1);

namespace App\Http\Forms\Users;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Span;
use App\Http\Forms\Schema\When;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Rules\Username;
use App\Support\Settings\Settings;
use Illuminate\Validation\Rule;

/** The fields of a user every form that takes one shares. */
final class UserFields
{
    private const int LONGEST_PASSWORD = 50;

    /** @return list<Field> */
    public static function name(): array
    {
        return [
            Field::text('pre_title')->texts('users.pre_title')->rules(['nullable', 'string', 'min:3', 'max:40']),
            Field::text('name')->texts('users.name')->rules(['required', 'string', 'max:30']),
            Field::text('middle_name')->texts('users.middle_name')->rules(['nullable', 'string', 'max:30']),
            Field::text('surname')->texts('users.surname')->rules(['required', 'string', 'max:60']),
            Field::text('post_title')->texts('users.post_title')->rules(['nullable', 'string', 'max:30']),
        ];
    }

    /** @return list<Field> the login name, and the password given or generated for one use */
    public static function login(): array
    {
        return [self::username(null), ...self::newPassword()];
    }

    /** @return list<Field> */
    public static function newPassword(): array
    {
        return [
            Field::checkbox('generate_password')->texts('users.generate_password')->rules(['boolean']),
            self::password()->enabledWhen(When::field('generate_password')->notEquals(true)),
        ];
    }

    /**
     * Unique among the archived users too, who may be restored with it, and in every tenant. The old version takes
     * other lengths where a member is added than where a user is.
     */
    public static function username(?User $user, int $shortest = 5, int $longest = 20): Field
    {
        return Field::text('login')->texts('users.login')
            ->rules(['required', 'string', "between:{$shortest},{$longest}", new Username, Rule::unique('users', 'login')->ignore($user?->id)]);
    }

    public static function password(): Field
    {
        $settings = app(Settings::class);
        $shortest = $settings->int('security_password_length');
        $level = max(1, min(4, (int) $settings->string('security_password_level')));

        return Field::password('password')->texts('users.password')->help((string) __('users.password_help', ['count' => $shortest]))->span(Span::Full)->strength($level)
            ->rules(['required', 'string', 'min:'.$shortest, 'max:'.self::LONGEST_PASSWORD, new StrongPassword($shortest, $level), 'confirmed']);
    }

    public static function comment(): Field
    {
        return Field::textarea('comment')->texts('users.comment')->rules(['nullable', 'string', 'max:250']);
    }

    public static function birthday(): Field
    {
        $optional = app(Settings::class)->bool('users_birthday_empty_enabled');

        return Field::date('birthday')->texts('users.birthday')
            ->rules([$optional ? 'nullable' : 'required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01']);
    }
}
