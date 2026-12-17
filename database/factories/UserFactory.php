<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** @var class-string<User> */
    protected $model = User::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $person = Czech::person();

        return [
            'member_id' => Member::factory(),
            'name' => $person['name'],
            'surname' => $person['surname'],
            'login' => Czech::login($person['name'], $person['surname']),
            'birthday' => Czech::faker()->dateTimeBetween('-75 years', '-18 years')->format('Y-m-d'),
            'password_is_onetime' => Czech::faker()->boolean(),
            // Fixed, not random: where the login lands depends on the kind of user (`LandingPage`).
            'type' => UserKind::MainUser,
            'application_password' => Str::random(12),
            'settings' => [],
        ];
    }
}
