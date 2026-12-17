<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enums\LinkMedium;
use App\Models\Link;
use Database\Factories\Support\Czech;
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
            'name' => 'spoj '.Czech::site(),
            'medium' => Czech::pick(LinkMedium::cases()),
            'bitrate' => Czech::pick([100, 300, 1000]) * 1_000_000,
            'duplex' => true,
        ];
    }
}
