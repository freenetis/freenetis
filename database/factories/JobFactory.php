<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\ApprovalState;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    /** @var class-string<Job> */
    protected $model = Job::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'state' => fake()->randomElement(ApprovalState::cases()),
            'user_id' => User::factory(),
        ];
    }
}
