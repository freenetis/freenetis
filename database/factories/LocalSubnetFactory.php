<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LocalSubnet;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LocalSubnet>
 */
class LocalSubnetFactory extends Factory
{
    /** @var class-string<LocalSubnet> */
    protected $model = LocalSubnet::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'network_address' => Czech::network(),
        ];
    }
}
