<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\JobReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobReport>
 */
class JobReportFactory extends Factory
{
    /** @var class-string<JobReport> */
    protected $model = JobReport::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'description' => fake()->paragraph(),
            'price_per_hour' => fake()->randomFloat(2, 0, 10000),
            'price_per_km' => fake()->randomFloat(2, 0, 10000),
            'concept' => fake()->boolean(),
            'payment_type' => fake()->boolean(),
        ];
    }
}
