<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Member;
use App\Models\User;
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
        return [
            'member_id' => Member::factory(),
            'password_is_onetime' => fake()->boolean(),
            'type' => fake()->numberBetween(1, 1000),
            'application_password' => Str::limit(fake()->sentence(), 50, ''),
            'settings' => [],
        ];
    }
}
