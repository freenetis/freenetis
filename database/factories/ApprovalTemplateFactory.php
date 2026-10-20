<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ApprovalTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApprovalTemplate>
 */
class ApprovalTemplateFactory extends Factory
{
    /** @var class-string<ApprovalTemplate> */
    protected $model = ApprovalTemplate::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Str::limit(fake()->sentence(), 100, ''),
            'comment' => fake()->paragraph(),
            'state' => fake()->numberBetween(1, 1000),
        ];
    }
}
