<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Subnet;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subnet>
 */
class SubnetFactory extends Factory
{
    /** @var class-string<Subnet> */
    protected $model = Subnet::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => Czech::site().' - klienti',
            'network_address' => Czech::network(),
        ];
    }
}
