<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ApiAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApiAccount>
 */
class ApiAccountFactory extends Factory
{
    /** @var class-string<ApiAccount> */
    protected $model = ApiAccount::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'token' => Str::upper(Str::random(32)),
            'enabled' => fake()->boolean(),
            'readonly' => fake()->boolean(),
            'allowed_paths' => fake()->paragraph(),
        ];
    }
}
