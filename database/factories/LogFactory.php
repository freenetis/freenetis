<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Log;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Log>
 */
class LogFactory extends Factory
{
    /** @var class-string<Log> */
    protected $model = Log::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'table_name' => Str::limit(fake()->sentence(), 255, ''),
            'action' => fake()->numberBetween(1, 1000),
            'object_id' => fake()->numberBetween(1, 1000),
            'user_id' => User::factory(),
        ];
    }
}
