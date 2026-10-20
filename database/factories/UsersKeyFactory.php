<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Models\UsersKey;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsersKey>
 */
class UsersKeyFactory extends Factory
{
    /** @var class-string<UsersKey> */
    protected $model = UsersKey::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'key' => fake()->paragraph(),
        ];
    }
}
