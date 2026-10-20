<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Street;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Street>
 */
class StreetFactory extends Factory
{
    /** @var class-string<Street> */
    protected $model = Street::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'street' => Str::limit(fake()->sentence(), 30, ''),
        ];
    }
}
