<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DeviceActiveLink;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DeviceActiveLink>
 */
class DeviceActiveLinkFactory extends Factory
{
    /** @var class-string<DeviceActiveLink> */
    protected $model = DeviceActiveLink::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'url_pattern' => Str::limit(fake()->sentence(), 255, ''),
            'name' => Str::limit(fake()->sentence(), 50, ''),
            'title' => Str::limit(fake()->sentence(), 50, ''),
            'show_in_user_grid' => fake()->boolean(),
            'show_in_grid' => fake()->boolean(),
            'as_form' => fake()->boolean(),
        ];
    }
}
