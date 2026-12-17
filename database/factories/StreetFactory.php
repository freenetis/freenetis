<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Street;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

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
            'street' => Czech::street(),
        ];
    }
}
