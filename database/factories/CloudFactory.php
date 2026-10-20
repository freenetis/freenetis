<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Cloud;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cloud>
 */
class CloudFactory extends Factory
{
    /** @var class-string<Cloud> */
    protected $model = Cloud::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Str::limit(fake()->sentence(), 50, ''),
        ];
    }
}
