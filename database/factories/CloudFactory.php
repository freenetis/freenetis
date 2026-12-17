<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Cloud;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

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
            'name' => 'spoj '.Czech::site(),
        ];
    }
}
