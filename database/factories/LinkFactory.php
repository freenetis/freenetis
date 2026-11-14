<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\LinkMedium;
use App\Models\Link;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Link>
 */
class LinkFactory extends Factory
{
    /** @var class-string<Link> */
    protected $model = Link::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'medium' => fake()->randomElement(LinkMedium::cases()),
        ];
    }
}
